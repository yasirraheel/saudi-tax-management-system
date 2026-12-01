<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Contact;
use App\Models\Expense;
use App\Models\ExpenseLine;
use App\Models\Tax;
use App\Support\CurrentCompany;
use App\Support\Locks;
use App\Support\Poster;
use Illuminate\Http\Request;

class ExpensesController extends Controller
{
    public const GCC = ['Saudi Arabia', 'UAE', 'Bahrain', 'Kuwait', 'Oman', 'Qatar'];
    public const TAX_TREATMENTS = ['VAT Registered', 'Non VAT Registered'];

    public function index(Request $request)
    {
        $cid = CurrentCompany::id();
        $view = $request->query('view');
        if (! in_array($view, ['billable', 'non-billable', 'receipts', 'no-receipts'], true)) {
            $view = null;
        }
        $all = Expense::with(['account', 'vendor', 'customer', 'bankAccount'])
            ->where('company_id', $cid)->orderByDesc('date')->orderByDesc('id')->get();
        $expenses = $all
            ->when($view === 'billable', fn ($x) => $x->filter(fn ($e) => $e->isBillable()))
            ->when($view === 'non-billable', fn ($x) => $x->filter(fn ($e) => ! $e->isBillable()))
            ->when($view === 'receipts', fn ($x) => $x->filter(fn ($e) => ! empty($e->receipt_path)))
            ->when($view === 'no-receipts', fn ($x) => $x->filter(fn ($e) => empty($e->receipt_path)))
            ->values();
        $stats = ['count' => $all->count(), 'gross' => $all->sum('gross'), 'vat' => $all->sum('vat_amount'), 'checks' => $all->where('status', 'VAT check')->count()];
        return view('app.expenses.index', ['expenses' => $expenses, 'stats' => $stats, 'view' => $view]);
    }

    private function formData(?Expense $expense): array
    {
        $cid = CurrentCompany::id();
        $accounts = Account::where('company_id', $cid)->orderBy('type')->orderBy('name')->get();
        return [
            'expense' => $expense,
            'accounts' => $accounts->whereIn('type', ['Expense', 'Cost of Goods Sold', 'Other Expense']),
            'taxes' => Tax::where('company_id', $cid)->where('is_active', true)->orderByDesc('is_default')->get(),
            'vendors' => Contact::where('company_id', $cid)->whereIn('type', ['Supplier', 'Both'])->orderBy('name')->get(),
            'customers' => Contact::where('company_id', $cid)->whereIn('type', ['Customer', 'Both'])->orderBy('name')->get(),
            'projects' => \App\Models\Project::where('company_id', $cid)->where('status', 'Active')->orderBy('name')->get(),
            'bankAccounts' => BankAccount::where('company_id', $cid)->get(),
            'gcc' => self::GCC,
            'taxTreatments' => self::TAX_TREATMENTS,
        ];
    }

    public function create()
    {
        return view('app.expenses.create', $this->formData(null));
    }

    public function edit(string $number)
    {
        $expense = Expense::with('lines')->where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        return view('app.expenses.edit', $this->formData($expense));
    }

    public function store(Request $request)
    {
        if (Locks::blocked('Purchases', $request->input('date'))) {
            return back()->withInput()->with('error', Locks::message('Purchases'));
        }
        $expense = $this->saveExpense($request, null);
        return redirect()->route('app.expenses.index')->with('success', "Expense {$expense->number} saved.");
    }

    public function update(Request $request, string $number)
    {
        $expense = Expense::where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        if (Locks::blocked('Purchases', $expense->date)) {
            return back()->with('error', Locks::message('Purchases'));
        }
        $this->saveExpense($request, $expense);
        return redirect()->route('app.expenses.index')->with('success', "Expense {$number} updated.");
    }

    private function saveExpense(Request $request, ?Expense $existing): Expense
    {
        $cid = CurrentCompany::id();
        $data = $request->validate([
            'date' => 'required|date',
            'amount' => 'nullable|numeric|min:0',
            'amount_is' => 'nullable|in:inclusive,exclusive',
            'account_id' => 'nullable|integer',
            'tax_id' => 'nullable|integer',
            'bank_account_id' => 'nullable|integer',
            'vendor_id' => 'nullable|integer',
            'customer_id' => 'nullable|integer',
            'project_id' => 'nullable|integer',
            'paid_to' => 'nullable|string|max:120',
            'tax_treatment' => 'nullable|string|max:30',
            'place_of_supply' => 'nullable|string|max:40',
            'reference' => 'nullable|string|max:60',
            'itemize' => 'nullable|boolean',
            'lines' => 'nullable|array',
            'lines.*.account_id' => 'nullable|integer',
            'lines.*.notes' => 'nullable|string|max:255',
            'lines.*.tax_id' => 'nullable|integer',
            'lines.*.amount' => 'nullable|numeric|min:0',
        ]);
        $taxes = Tax::where('company_id', $cid)->get()->keyBy('id');
        $split = function (float $amount, ?int $taxId, string $mode) use ($taxes): array {
            $rate = $taxId && $taxes->has($taxId) ? (float) $taxes[$taxId]->rate : 0.0;
            if ($mode === 'inclusive') {
                $net = $rate > 0 ? round($amount / (1 + $rate / 100), 2) : $amount;
                return [$net, round($amount - $net, 2), $amount];
            }
            $vat = round($amount * $rate / 100, 2);
            return [$amount, $vat, round($amount + $vat, 2)];
        };
        $mode = $data['amount_is'] ?? 'exclusive';
        $itemized = $request->boolean('itemize');

        $vendor = ! empty($data['vendor_id']) ? Contact::where('company_id', $cid)->find($data['vendor_id']) : null;
        $paidTo = $vendor ? ($vendor->display_name ?: $vendor->name) : ($data['paid_to'] ?? 'Unknown');

        if ($existing) {
            // Reverse the old bank line before re-creating it below.
            $this->removeBankLine($existing);
            Poster::unpost('expense', $existing->id);
            $existing->lines()->delete();
            $number = $existing->number;
        } else {
            $number = 'EXP-' . (1043 + Expense::where('company_id', $cid)->count());
        }

        $lineRows = [];
        if ($itemized) {
            $net = $vat = $gross = 0.0;
            foreach ((array) ($data['lines'] ?? []) as $l) {
                $amt = (float) ($l['amount'] ?? 0);
                if ($amt <= 0) {
                    continue;
                }
                [$ln, $lv, $lg] = $split($amt, ! empty($l['tax_id']) ? (int) $l['tax_id'] : null, $mode);
                $lineRows[] = ['account_id' => ! empty($l['account_id']) ? (int) $l['account_id'] : null, 'notes' => $l['notes'] ?? null, 'tax_id' => ! empty($l['tax_id']) ? (int) $l['tax_id'] : null, 'net_amount' => $ln, 'tax_amount' => $lv, 'total_amount' => $lg];
                $net += $ln; $vat += $lv; $gross += $lg;
            }
        } else {
            [$net, $vat, $gross] = $split((float) ($data['amount'] ?? 0), ! empty($data['tax_id']) ? (int) $data['tax_id'] : null, $mode);
        }
        $firstAccountId = $itemized ? ($lineRows[0]['account_id'] ?? null) : (! empty($data['account_id']) ? (int) $data['account_id'] : null);
        $account = $firstAccountId ? Account::where('company_id', $cid)->find($firstAccountId) : null;

        $receiptPath = $existing?->receipt_path;
        if ($request->hasFile('receipt')) {
            $receiptPath = $request->file('receipt')->store('receipts/' . $cid, 'local');
        }

        $payload = [
            'company_id' => $cid, 'number' => $number, 'paid_to' => $paidTo,
            'date' => $data['date'], 'category' => $account?->name ?? 'Other',
            'account_id' => $firstAccountId,
            'vendor_id' => $vendor?->id, 'customer_id' => ! empty($data['customer_id']) ? (int) $data['customer_id'] : null, 'project_id' => ! empty($data['project_id']) ? (int) $data['project_id'] : null,
            'bank_account_id' => ! empty($data['bank_account_id']) ? (int) $data['bank_account_id'] : null,
            'tax_treatment' => $data['tax_treatment'] ?? null, 'place_of_supply' => $data['place_of_supply'] ?? null,
            'reference' => $data['reference'] ?? null,
            'net' => round($net, 2), 'vat_amount' => round($vat, 2), 'gross' => round($gross, 2),
            'tax_id' => $itemized ? null : (! empty($data['tax_id']) ? (int) $data['tax_id'] : null),
            'receipt_path' => $receiptPath,
            'status' => $existing?->status ?? 'Posted',
        ];
        $expense = $existing ?? new Expense();
        $expense->fill($payload);
        $expense->save();

        foreach ($lineRows as $row) {
            ExpenseLine::create($row + ['company_id' => $cid, 'expense_id' => $expense->id]);
        }
        $expense->refresh();
        Poster::expense($expense);
        $this->addBankLine($expense);
        return $expense;
    }

    private function addBankLine(Expense $expense): void
    {
        if (! $expense->bank_account_id) {
            return;
        }
        $account = BankAccount::where('company_id', $expense->company_id)->find($expense->bank_account_id);
        if (! $account) {
            return;
        }
        $account->increment('balance', -(float) $expense->gross);
        BankTransaction::create([
            'bank_account_id' => $account->id, 'date' => $expense->date->toDateString(),
            'description' => 'Expense ' . $expense->number . ' · ' . $expense->paid_to,
            'amount' => -(float) $expense->gross,
            'category' => 'Expense', 'source' => 'expense', 'counted' => true,
            'matched_ref' => $expense->number, 'payment_id' => null,
        ]);
    }

    private function removeBankLine(Expense $expense): void
    {
        $lines = BankTransaction::where('source', 'expense')->where('matched_ref', $expense->number)->get();
        foreach ($lines as $line) {
            BankAccount::where('id', $line->bank_account_id)->increment('balance', -(float) $line->amount);
            $line->delete();
        }
    }

    public function destroy(string $number)
    {
        $expense = Expense::where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        if (Locks::blocked('Purchases', $expense->date)) {
            return back()->with('error', Locks::message('Purchases'));
        }
        Poster::unpost('expense', $expense->id);
        $this->removeBankLine($expense);
        $expense->lines()->delete();
        $expense->delete();
        return redirect()->route('app.expenses.index')->with('success', "Expense {$number} deleted.");
    }

    public function markChecked(string $number)
    {
        $expense = Expense::where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        if ($expense->status === 'VAT check') {
            $expense->update(['status' => 'Posted']);
        }
        return redirect()->route('app.expenses.index')->with('success', "Expense {$number} checked and posted. The sidebar counter has been updated.");
    }
}
