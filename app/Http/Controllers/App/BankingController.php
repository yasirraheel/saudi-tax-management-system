<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Payment;
use App\Models\Reconciliation;
use App\Support\CurrentCompany;
use App\Support\Locks;
use Illuminate\Http\Request;

class BankingController extends Controller
{
    /** Zoho style money in / out types, used as the line category at entry. */
    public const CATEGORIES_IN = ['Sales', 'Other Income', 'Interest Income', 'Customer Payment', 'Transfer In'];
    public const CATEGORIES_OUT = ['Operating Expense', 'Supplier Payment', 'Rent', 'Utilities', 'Salaries', 'Bank Charges', 'Transfer Out'];

    public function index()
    {
        $accounts = BankAccount::where('company_id', CurrentCompany::id())->orderBy('bank_name')->get();
        foreach ($accounts as $account) {
            $account->pending = $account->uncategorizedCount();
            $account->lastReconciled = $account->reconciliations()->first()?->statement_date;
            $month = $account->transactions()->where('counted', true)
                ->whereYear('date', now()->year)->whereMonth('date', now()->month);
            $account->monthIn = (clone $month)->where('amount', '>', 0)->sum('amount');
            $account->monthOut = abs((clone $month)->where('amount', '<', 0)->sum('amount'));
            $account->linesCount = $account->transactions()->count();
        }
        return view('app.banking.index', [
            'accounts' => $accounts,
            'totalBalance' => $accounts->sum('balance'),
            'totalPending' => $accounts->sum('pending'),
        ]);
    }

    public function show(int $id)
    {
        $account = $this->account($id);
        $lines = $account->transactions()->orderByDesc('date')->orderByDesc('id')->get();
        return view('app.banking.show', [
            'account' => $account,
            'lines' => $lines,
            'pending' => $lines->filter(fn ($t) => $t->needsWork())->count(),
            'moneyIn' => $lines->where('counted', true)->where('amount', '>', 0)->sum('amount'),
            'moneyOut' => $lines->where('counted', true)->where('amount', '<', 0)->sum('amount'),
            'importPendingSum' => $lines->where('counted', false)->sum('amount'),
            'categoriesIn' => self::CATEGORIES_IN,
            'categoriesOut' => self::CATEGORIES_OUT,
        ]);
    }

    public function createAccount()
    {
        return view('app.banking.account-form', ['account' => null]);
    }

    public function storeAccount(Request $request)
    {
        $data = $request->validate([
            'bank_name' => 'required|string|max:80',
            'type' => 'required|in:Bank,Credit Card,Cash',
            'account_last4' => 'nullable|string|max:4',
            'opening_balance' => 'required|numeric',
        ]);
        $account = BankAccount::create($data + [
            'company_id' => CurrentCompany::id(),
            'balance' => $data['opening_balance'],
        ]);
        return redirect()->route('app.banking.show', $account->id)->with('success', "Account {$account->bank_name} added with an opening balance of SAR ".number_format($data['opening_balance'], 2).'.');
    }

    public function editAccount(int $id)
    {
        return view('app.banking.account-form', ['account' => $this->account($id)]);
    }

    public function updateAccount(Request $request, int $id)
    {
        $account = $this->account($id);
        $data = $request->validate([
            'bank_name' => 'required|string|max:80',
            'type' => 'required|in:Bank,Credit Card,Cash',
            'account_last4' => 'nullable|string|max:4',
        ]);
        $account->update($data);
        return redirect()->route('app.banking.show', $account->id)->with('success', 'Account updated. The balance itself only moves through transactions and payments, so it always adds up.');
    }

    public function destroyAccount(int $id)
    {
        $account = $this->account($id);
        $name = $account->bank_name;
        $account->delete();
        return redirect()->route('app.banking.index')->with('success', "Account {$name} and its statement lines were deleted. Payments recorded against it keep their figures.");
    }

    public function createTransaction(int $id)
    {
        return view('app.banking.transaction-form', [
            'account' => $this->account($id),
            'categoriesIn' => self::CATEGORIES_IN,
            'categoriesOut' => self::CATEGORIES_OUT,
        ]);
    }

    public function storeTransaction(Request $request, int $id)
    {
        if (Locks::blocked('Banking', $request->input('date'))) {
            return back()->with('error', Locks::message('Banking'));
        }
        $account = $this->account($id);
        $data = $request->validate([
            'direction' => 'required|in:in,out',
            'date' => 'required|date',
            'description' => 'required|string|max:160',
            'amount' => 'required|numeric|min:0.01',
            'category' => 'nullable|string|max:60',
        ]);
        $amount = $data['direction'] === 'in' ? abs((float) $data['amount']) : -abs((float) $data['amount']);
        BankTransaction::create([
            'bank_account_id' => $account->id, 'date' => $data['date'], 'description' => $data['description'],
            'amount' => $amount, 'category' => $data['category'] ?? null, 'source' => 'manual', 'counted' => true,
        ]);
        $account->increment('balance', $amount);
        return redirect()->route('app.banking.show', $account->id)->with('success', 'Transaction added and the balance updated.');
    }

    public function destroyTransaction(int $tid)
    {
        $line = $this->line($tid);
        if (Locks::blocked('Banking', $line->date)) {
            return back()->with('error', Locks::message('Banking'));
        }
        if ($line->source === 'payment') {
            return back()->with('error', 'This line belongs to a recorded payment. Delete the payment from its invoice or bill instead, so the document stays correct.');
        }
        $account = $line->bankAccount;
        if ($line->counted) {
            $account->decrement('balance', $line->amount);
        }
        $line->delete();
        return redirect()->route('app.banking.show', $account->id)->with('success', 'Statement line deleted and the balance recalculated.');
    }

    public function categorize(Request $request, int $tid)
    {
        $line = $this->line($tid);
        if ($line->matched_ref !== null) {
            return back()->with('error', 'This line is matched to a payment. Unmatch it before categorizing.');
        }
        $data = $request->validate(['category' => 'required|string|max:60']);
        if (! $line->counted) {
            $line->bankAccount->increment('balance', $line->amount);
        }
        $line->update(['category' => $data['category'], 'counted' => true]);
        return back()->with('success', 'Line categorized as '.$data['category'].'.');
    }

    public function uncategorize(int $tid)
    {
        $line = $this->line($tid);
        if ($line->source === 'import' && $line->counted) {
            $line->bankAccount->decrement('balance', $line->amount);
            $line->update(['category' => null, 'counted' => false]);
        } else {
            $line->update(['category' => null]);
        }
        return back()->with('success', 'Line moved back to uncategorized.');
    }

    public function matchForm(int $tid)
    {
        $line = $this->line($tid);
        $usedPaymentIds = BankTransaction::where('source', 'import')->whereNotNull('payment_id')->pluck('payment_id');
        $candidates = Payment::with(['invoice', 'bill', 'contact'])
            ->where('company_id', CurrentCompany::id())
            ->where('bank_account_id', $line->bank_account_id)
            ->whereNotIn('id', $usedPaymentIds)
            ->orderByDesc('date')->get()
            ->filter(fn ($p) => ($line->amount > 0 && $p->type === 'received') || ($line->amount < 0 && $p->type === 'made'))
            ->values();
        return view('app.banking.match', ['line' => $line, 'candidates' => $candidates]);
    }

    public function match(Request $request, int $tid)
    {
        $line = $this->line($tid);
        if ($line->category !== null) {
            return back()->with('error', 'This line is already categorized. Uncategorize it before matching.');
        }
        $data = $request->validate(['payment_id' => 'required|exists:payments,id']);
        $payment = Payment::where('company_id', CurrentCompany::id())->where('bank_account_id', $line->bank_account_id)->findOrFail($data['payment_id']);
        $ref = $payment->invoice?->number ?? $payment->bill?->number ?? 'Payment #'.$payment->id;
        $line->update(['matched_ref' => $ref, 'payment_id' => $payment->id]);
        return redirect()->route('app.banking.show', $line->bank_account_id)->with('success', "Line matched to {$ref}. The payment already moved the balance, so nothing is counted twice.");
    }

    public function unmatch(int $tid)
    {
        $line = $this->line($tid);
        if ($line->source === 'payment') {
            return back()->with('error', 'This line belongs to a recorded payment and stays matched to it. Delete the payment itself if it is wrong.');
        }
        $line->update(['matched_ref' => null, 'payment_id' => null]);
        return back()->with('success', 'Line unmatched. It is back in the uncategorized queue.');
    }

    public function importForm(int $id)
    {
        return view('app.banking.import', ['account' => $this->account($id)]);
    }

    public function importProcess(Request $request, int $id)
    {
        $account = $this->account($id);
        $request->validate(['statement' => 'required|file|max:2048']);
        $handle = fopen($request->file('statement')->getRealPath(), 'r');
        if ($handle === false) {
            return back()->with('error', 'The file could not be read.');
        }
        $imported = 0;
        $skipped = 0;
        $map = null;
        while (($row = fgetcsv($handle)) !== false) {
            if ($row === [null] || $row === []) {
                continue;
            }
            if ($map === null) {
                $map = $this->columnMap($row);
                if ($map !== null) {
                    continue; // header row consumed
                }
                $map = ['date' => 0, 'description' => 1, 'amount' => 2, 'debit' => null, 'credit' => null];
            }
            $parsed = $this->parseRow($row, $map);
            if ($parsed === null) {
                $skipped++;
                continue;
            }
            BankTransaction::create([
                'bank_account_id' => $account->id, 'date' => $parsed['date'], 'description' => $parsed['description'],
                'amount' => $parsed['amount'], 'source' => 'import', 'counted' => false,
            ]);
            $imported++;
        }
        fclose($handle);
        return redirect()->route('app.banking.show', $account->id)
            ->with('success', "Statement imported: {$imported} lines added as uncategorized".($skipped > 0 ? ", {$skipped} rows skipped (unreadable date or amount)" : '').'. Categorize or match them and they join the books.');
    }

    public function reconcileForm(int $id)
    {
        $account = $this->account($id);
        return view('app.banking.reconcile', [
            'account' => $account,
            'history' => $account->reconciliations()->get(),
            'unreconciled' => $account->transactions()->where('counted', true)->whereNull('reconciled_at')->count(),
        ]);
    }

    public function reconcile(Request $request, int $id)
    {
        $account = $this->account($id);
        $data = $request->validate([
            'statement_date' => 'required|date',
            'statement_balance' => 'required|numeric',
        ]);
        $book = $account->bookBalanceAt($data['statement_date']);
        $difference = round((float) $data['statement_balance'] - $book, 2);
        if (abs($difference) > 0.004) {
            return back()->withInput()->with('error', 'The statement balance does not match the books yet. Difference: SAR '.number_format($difference, 2).' (books show SAR '.number_format($book, 2).' up to that date). Categorize or match the pending lines first, then try again.');
        }
        $account->transactions()->where('counted', true)->whereDate('date', '<=', $data['statement_date'])->whereNull('reconciled_at')
            ->update(['reconciled_at' => now()]);
        Reconciliation::create([
            'bank_account_id' => $account->id, 'statement_date' => $data['statement_date'],
            'statement_balance' => $data['statement_balance'], 'book_balance' => $book,
        ]);
        return redirect()->route('app.banking.show', $account->id)->with('success', 'Account reconciled up to '.$data['statement_date'].'. Every counted line up to that date is now marked reconciled.');
    }

    private function account(int $id): BankAccount
    {
        return BankAccount::where('company_id', CurrentCompany::id())->findOrFail($id);
    }

    private function line(int $tid): BankTransaction
    {
        $line = BankTransaction::with('bankAccount')->findOrFail($tid);
        abort_unless((int) $line->bankAccount->company_id === CurrentCompany::id(), 404);
        return $line;
    }

    /** Detect a header row and map its columns, Zoho import style. Null when the first row is already data. */
    private function columnMap(array $row): ?array
    {
        $cells = array_map(fn ($c) => strtolower(trim((string) $c)), $row);
        $find = function (array $names) use ($cells) {
            foreach ($cells as $i => $cell) {
                foreach ($names as $name) {
                    if ($cell === $name || str_contains($cell, $name)) {
                        return $i;
                    }
                }
            }
            return null;
        };
        $date = $find(['date']);
        $description = $find(['description', 'narration', 'details', 'particulars', 'memo']);
        if ($date === null || $description === null) {
            return null;
        }
        return [
            'date' => $date, 'description' => $description,
            'amount' => $find(['amount']),
            'debit' => $find(['debit', 'withdrawal', 'money out']),
            'credit' => $find(['credit', 'deposit', 'money in']),
        ];
    }

    private function parseRow(array $row, array $map): ?array
    {
        $rawDate = trim((string) ($row[$map['date']] ?? ''));
        $time = strtotime($rawDate);
        if ($time === false) {
            return null;
        }
        $description = trim((string) ($row[$map['description']] ?? ''));
        if ($map['debit'] !== null || $map['credit'] !== null) {
            $debit = $this->money($row[$map['debit']] ?? null);
            $credit = $this->money($row[$map['credit']] ?? null);
            $amount = round($credit - $debit, 2);
        } elseif ($map['amount'] !== null) {
            $amount = $this->money($row[$map['amount']] ?? null);
        } else {
            return null;
        }
        if ($amount === 0.0) {
            return null;
        }
        return ['date' => date('Y-m-d', $time), 'description' => $description !== '' ? $description : 'Statement line', 'amount' => $amount];
    }

    private function money($value): float
    {
        if ($value === null) {
            return 0.0;
        }
        $clean = preg_replace('/[^0-9.\-]/', '', (string) $value);
        return is_numeric($clean) ? (float) $clean : 0.0;
    }
}
