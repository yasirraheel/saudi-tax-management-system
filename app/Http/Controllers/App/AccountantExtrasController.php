<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Contact;
use App\Models\CurrencyAdjustment;
use App\Models\Expense;
use App\Models\ModuleLock;
use App\Models\Tax;
use App\Models\TaxPayment;
use App\Models\VatReturn;
use App\Support\ChartDefaults;
use App\Support\CurrentCompany;
use App\Support\Poster;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The Accountant children that are not journals or the chart:
 * Bulk Update, Tax Payments, Tax Adjustments, Currency
 * Adjustments and Transaction Locking.
 */
class AccountantExtrasController extends Controller
{
    // ---------- Bulk Update ----------

    public function bulkUpdate(Request $request)
    {
        $cid = CurrentCompany::id();
        $matches = collect();
        $type = $request->query('type', 'expense');
        if ($request->query('searched')) {
            $matches = $this->bulkMatches($request, $cid, $type);
        }
        return view('app.accounting.bulk-update', [
            'type' => $type, 'matches' => $matches,
            'contacts' => Contact::where('company_id', $cid)->orderBy('name')->get(),
            'accounts' => Account::where('company_id', $cid)->whereIn('type', ['Expense', 'Cost of Goods Sold', 'Other Expense'])->orderBy('name')->get(),
            'taxes' => Tax::where('company_id', $cid)->get(),
        ]);
    }

    private function bulkMatches(Request $request, int $cid, string $type)
    {
        $model = match ($type) {
            'invoice' => \App\Models\Invoice::class,
            'bill' => \App\Models\Bill::class,
            'credit_note' => \App\Models\CreditNote::class,
            'vendor_credit' => \App\Models\VendorCredit::class,
            default => Expense::class,
        };
        return $model::with($type === 'expense' ? ['vendor', 'customer'] : ['contact'])->where('company_id', $cid)
            ->when($type !== 'expense', fn ($q) => $q->where('status', 'Draft'))
            ->when($request->filled('contact_id'), fn ($q) => $q->where('contact_id', $request->query('contact_id')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('date', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('date', '<=', $request->query('to')))
            ->when($request->filled('min'), fn ($q) => $q->where('gross', '>=', $request->query('min')))
            ->when($request->filled('max'), fn ($q) => $q->where('gross', '<=', $request->query('max')))
            ->when($type === 'expense' && $request->filled('account_id'), fn ($q) => $q->where('account_id', $request->query('account_id')))
            ->orderBy('date')->limit(200)->get();
    }

    public function bulkApply(Request $request)
    {
        $cid = CurrentCompany::id();
        $type = $request->input('type', 'expense');
        $ids = array_map('intval', (array) $request->input('ids', []));
        if ($ids === []) {
            return back()->with('err', 'Tick at least one transaction first.');
        }
        $changed = 0;
        if ($type === 'expense') {
            $account = Account::where('company_id', $cid)->findOrFail($request->input('new_account_id'));
            foreach (Expense::where('company_id', $cid)->whereIn('id', $ids)->get() as $expense) {
                $expense->update(['account_id' => $account->id, 'category' => $account->name]);
                Poster::expense($expense->fresh());
                $changed++;
            }
            return back()->with('ok', "{$changed} expenses moved to {$account->name} and re-posted.");
        }
        $tax = Tax::where('company_id', $cid)->findOrFail($request->input('new_tax_id'));
        $map = [
            'invoice' => [\App\Models\Invoice::class, 'invoice_lines', 'invoice_id'],
            'bill' => [\App\Models\Bill::class, 'bill_lines', 'bill_id'],
            'credit_note' => [\App\Models\CreditNote::class, 'credit_note_lines', 'credit_note_id'],
            'vendor_credit' => [\App\Models\VendorCredit::class, 'vendor_credit_lines', 'vendor_credit_id'],
        ];
        [$model, $table, $fk] = $map[$type];
        foreach ($model::where('company_id', $cid)->where('status', 'Draft')->whereIn('id', $ids)->get() as $doc) {
            DB::table($table)->where($fk, $doc->id)->update([
                'tax_id' => $tax->id, 'tax_rate' => $tax->rate,
                'tax_amount' => DB::raw('ROUND(net_amount * '.((float) $tax->rate).' / 100, 2)'),
                'total_amount' => DB::raw('net_amount + ROUND(net_amount * '.((float) $tax->rate).' / 100, 2)'),
            ]);
            $doc->update([
                'vat_amount' => (float) DB::table($table)->where($fk, $doc->id)->sum('tax_amount'),
                'gross' => (float) DB::table($table)->where($fk, $doc->id)->sum('total_amount'),
            ]);
            $changed++;
        }
        return back()->with('ok', "{$changed} draft documents now use {$tax->name}.");
    }

    // ---------- Tax Payments ----------

    public function taxPayments()
    {
        $cid = CurrentCompany::id();
        $returns = VatReturn::where('company_id', $cid)->orderByDesc('period_start')->get()->map(function ($r) {
            $paid = (float) TaxPayment::where('vat_return_id', $r->id)->sum('amount');
            $r->paid_amount = $paid;
            $r->due_amount = max(0, (float) $r->net_due - $paid);
            return $r;
        });
        return view('app.accounting.tax-payments', [
            'returns' => $returns,
            'history' => TaxPayment::with(['vatReturn', 'bankAccount'])->where('company_id', $cid)->orderByDesc('date')->get(),
            'banks' => BankAccount::where('company_id', $cid)->orderBy('bank_name')->get(),
        ]);
    }

    public function taxPaymentStore(Request $request)
    {
        $cid = CurrentCompany::id();
        $data = $request->validate([
            'vat_return_id' => ['nullable', 'integer'],
            'date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'bank_account_id' => ['required', 'integer'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $bank = BankAccount::where('company_id', $cid)->findOrFail($data['bank_account_id']);
        $payment = TaxPayment::create($data + ['company_id' => $cid]);
        $vatPayable = Poster::account($cid, 'VAT Payable');
        $bankAccount = ChartDefaults::chartForBank($bank);
        Poster::manual($cid, $data['date'], 'Tax payment '.($data['reference'] ?? ''), [
            [$vatPayable, (float) $data['amount'], 0],
            [$bankAccount, 0, (float) $data['amount']],
        ], 'tax_payment', $payment->id);
        BankTransaction::create([
            'bank_account_id' => $bank->id, 'date' => $data['date'],
            'description' => 'VAT payment to ZATCA'.($data['reference'] ? ' ('.$data['reference'].')' : ''),
            'amount' => -1 * (float) $data['amount'], 'source' => 'tax_payment',
            'matched_ref' => 'TAXPAY-'.$payment->id, 'counted' => true,
        ]);
        $bank->decrement('balance', (float) $data['amount']);
        if (! empty($data['vat_return_id'])) {
            $ret = VatReturn::where('company_id', $cid)->find($data['vat_return_id']);
            if ($ret) {
                $paid = (float) TaxPayment::where('vat_return_id', $ret->id)->sum('amount');
                if ($paid >= (float) $ret->net_due && $ret->status === 'Filed') {
                    $ret->update(['status' => 'Paid']);
                }
            }
        }
        return back()->with('ok', 'Tax payment recorded and posted.');
    }

    public function taxPaymentDestroy(int $id)
    {
        $cid = CurrentCompany::id();
        $payment = TaxPayment::where('company_id', $cid)->findOrFail($id);
        Poster::unpost('tax_payment', $payment->id);
        $tx = BankTransaction::where('source', 'tax_payment')->where('matched_ref', 'TAXPAY-'.$payment->id)->first();
        if ($tx) {
            BankAccount::where('company_id', $cid)->where('id', $tx->bank_account_id)->increment('balance', abs((float) $tx->amount));
            $tx->delete();
        }
        $payment->delete();
        return back()->with('ok', 'Tax payment removed and its journal reversed.');
    }

    // ---------- Tax Adjustments ----------

    public function taxAdjustments()
    {
        $cid = CurrentCompany::id();
        $rows = [];
        foreach (VatReturn::where('company_id', $cid)->orderByDesc('period_start')->get() as $ret) {
            $details = json_decode($ret->details ?? '[]', true) ?: [];
            foreach (($details['adjustments'] ?? []) as $box => $amount) {
                if ((float) $amount != 0) {
                    $rows[] = ['date' => $ret->period_start, 'ref' => $ret->period, 'amount' => (float) $amount, 'reason' => 'Box '.$box.' adjustment on the '.$ret->period.' return'];
                }
            }
            if ((float) $ret->corrections != 0) {
                $rows[] = ['date' => $ret->period_start, 'ref' => $ret->period, 'amount' => (float) $ret->corrections, 'reason' => 'Corrections from a previous period on the '.$ret->period.' return'];
            }
        }
        return view('app.accounting.tax-adjustments', ['rows' => $rows]);
    }

    // ---------- Currency Adjustments ----------

    public function currencyAdjustments()
    {
        $cid = CurrentCompany::id();
        return view('app.accounting.currency-adjustments', [
            'rows' => CurrencyAdjustment::with('account')->where('company_id', $cid)->orderByDesc('date')->get(),
            'accounts' => Account::where('company_id', $cid)->orderBy('type')->orderBy('name')->get(),
        ]);
    }

    public function currencyAdjustmentStore(Request $request)
    {
        $cid = CurrentCompany::id();
        $data = $request->validate([
            'date' => ['required', 'date'],
            'currency' => ['required', 'string', 'max:10'],
            'exchange_rate' => ['required', 'numeric', 'min:0'],
            'amount' => ['required', 'numeric'],
            'account_id' => ['required', 'integer'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $adj = CurrencyAdjustment::create($data + ['company_id' => $cid]);
        $account = Account::where('company_id', $cid)->findOrFail($data['account_id']);
        $gainLoss = Account::firstOrCreate(
            ['company_id' => $cid, 'name' => 'Exchange Gain or Loss'],
            ['type' => 'Income', 'detail' => 'Other Income', 'is_system' => false]
        );
        $amount = (float) $data['amount'];
        $lines = $amount >= 0
            ? [[$account, abs($amount), 0], [$gainLoss, 0, abs($amount)]]
            : [[$gainLoss, abs($amount), 0], [$account, 0, abs($amount)]];
        Poster::manual($cid, $data['date'], 'Currency adjustment '.$data['currency'].' @ '.$data['exchange_rate'], $lines, 'currency_adjustment', $adj->id);
        return back()->with('ok', 'Currency adjustment recorded and posted.');
    }

    public function currencyAdjustmentDestroy(int $id)
    {
        $cid = CurrentCompany::id();
        $adj = CurrencyAdjustment::where('company_id', $cid)->findOrFail($id);
        Poster::unpost('currency_adjustment', $adj->id);
        $adj->delete();
        return back()->with('ok', 'Currency adjustment removed and its journal reversed.');
    }

    // ---------- Transaction Locking ----------

    public function locking()
    {
        $cid = CurrentCompany::id();
        $locks = ModuleLock::where('company_id', $cid)->get()->keyBy('module');
        return view('app.accounting.locking', ['locks' => $locks, 'modules' => ModuleLock::MODULES]);
    }

    public function lockingStore(Request $request)
    {
        $cid = CurrentCompany::id();
        $data = $request->validate([
            'module' => ['required', 'in:'.implode(',', ModuleLock::MODULES).',All'],
            'locked_through' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $modules = $data['module'] === 'All' ? ModuleLock::MODULES : [$data['module']];
        foreach ($modules as $module) {
            ModuleLock::updateOrCreate(
                ['company_id' => $cid, 'module' => $module],
                ['locked_through' => $data['locked_through'], 'reason' => $data['reason'] ?? null]
            );
        }
        return back()->with('ok', 'Lock saved. Documents in the locked period can now only be changed by the owner.');
    }

    public function lockingDestroy(string $module)
    {
        ModuleLock::where('company_id', CurrentCompany::id())->where('module', $module)->delete();
        return back()->with('ok', 'Lock removed for '.$module.'.');
    }
}
