<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Bill;
use App\Models\CreditNote;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Tax;
use App\Models\VendorCredit;
use App\Support\CurrentCompany;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;

class ReportsController extends Controller
{
    private function money($v) { return 'SAR '.number_format((float) $v, 2); }

    public function index()
    {
        $cid = CurrentCompany::id();
        $rev = Invoice::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('net') - CreditNote::where('company_id', $cid)->sum('net');
        $costs = Bill::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('net') - VendorCredit::where('company_id', $cid)->sum('net')
            + Expense::where('company_id', $cid)->sum('net');
        $openRecv = Invoice::where('company_id', $cid)->whereNotIn('status', ['Draft', 'Paid'])->get()->sum(fn ($i) => $i->balanceDue());
        $openPay = Bill::where('company_id', $cid)->whereNotIn('status', ['Draft', 'Paid'])->get()->sum(fn ($b) => $b->balanceDue());
        $assets = Account::where('company_id', $cid)->where('type', 'Asset')->get()->sum(fn ($a) => $a->balance());
        $cards = [
            ['slug' => 'profit-and-loss', 'title' => 'Profit and Loss', 'desc' => 'Revenue, costs and profit from live documents, credit notes included.', 'figure' => $this->money($rev - $costs), 'label' => 'Net profit'],
            ['slug' => 'balance-sheet', 'title' => 'Balance Sheet', 'desc' => 'Assets, liabilities and equity from the journal, always balanced.', 'figure' => $this->money($assets), 'label' => 'Total assets'],
            ['slug' => 'trial-balance', 'title' => 'Trial Balance', 'desc' => 'Every account with its debit and credit totals from the journal.', 'figure' => JournalLine::whereHas('entry', fn ($q) => $q->where('company_id', $cid))->distinct('account_id')->count('account_id').' accounts', 'label' => 'With activity'],
            ['slug' => 'general-ledger', 'title' => 'General Ledger', 'desc' => 'Every journal entry and its lines, in date order.', 'figure' => JournalEntry::where('company_id', $cid)->count().' entries', 'label' => 'Posted'],
            ['slug' => 'account-transactions', 'title' => 'Account Transactions', 'desc' => 'The ledger of each account on its own, with running totals.', 'figure' => JournalLine::whereHas('entry', fn ($q) => $q->where('company_id', $cid))->count().' lines', 'label' => 'Journal lines'],
            ['slug' => 'vat-reconciliation', 'title' => 'VAT Reconciliation', 'desc' => 'Output and input tax per tax rate, tied to the return boxes.', 'figure' => $this->money($this->netVat($cid)), 'label' => 'Net VAT position'],
            ['slug' => 'vat-audit', 'title' => 'VAT Audit Report', 'desc' => 'Every document carrying VAT, ready for an audit trail.', 'figure' => (Invoice::where('company_id', $cid)->count() + Bill::where('company_id', $cid)->count() + Expense::where('company_id', $cid)->count()).' documents', 'label' => 'With tax'],
            ['slug' => 'receivables-aging', 'title' => 'Receivables Aging', 'desc' => 'Who owes you and how late it is, by balance due.', 'figure' => $this->money($openRecv), 'label' => 'Open receivables'],
            ['slug' => 'payables-aging', 'title' => 'Payables Aging', 'desc' => 'Who you owe and how late it is, by balance due.', 'figure' => $this->money($openPay), 'label' => 'Open payables'],
            ['slug' => 'sales-by-customer', 'title' => 'Sales by Customer', 'desc' => 'Invoiced totals per customer, credit notes shown apart.', 'figure' => $this->money(Invoice::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('net')), 'label' => 'Invoiced net'],
            ['slug' => 'sales-by-item', 'title' => 'Sales by Item', 'desc' => 'Quantities and amounts per item and service sold.', 'figure' => Invoice::where('company_id', $cid)->withCount('lines')->get()->sum('lines_count').' lines', 'label' => 'Invoice lines'],
            ['slug' => 'purchases-by-vendor', 'title' => 'Purchases by Vendor', 'desc' => 'Billed totals per supplier, vendor credits shown apart.', 'figure' => $this->money(Bill::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('net')), 'label' => 'Billed net'],
            ['slug' => 'expenses-by-category', 'title' => 'Expenses by Category', 'desc' => 'Where the money went, grouped by expense category.', 'figure' => $this->money(Expense::where('company_id', $cid)->sum('gross')), 'label' => 'Total expenses'],
            ['slug' => 'cash-flow', 'title' => 'Cash Flow', 'desc' => 'Counted bank movement, separated from accrual profit.', 'figure' => $this->money(BankAccount::where('company_id', $cid)->sum('balance')), 'label' => 'Bank balances'],
        ];
        return view('app.reports.index', ['cards' => $cards, 'net' => $rev - $costs, 'rev' => $rev]);
    }

    private function netVat(int $cid): float
    {
        $out = Invoice::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('vat_amount') - CreditNote::where('company_id', $cid)->sum('vat_amount');
        $in = Bill::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('vat_amount') - VendorCredit::where('company_id', $cid)->sum('vat_amount')
            + Expense::where('company_id', $cid)->sum('vat_amount');
        return (float) ($out - $in);
    }

    /** Same report data for the mobile API, with the tenant passed in explicitly. */
    public function apiData(string $slug, int $cid): array
    {
        return $this->build($slug, $cid);
    }

    private function build(string $slug, ?int $companyId = null): array
    {
        $cid = $companyId ?? CurrentCompany::id();
        $company = $companyId ? \App\Models\Company::findOrFail($companyId) : CurrentCompany::get();
        $base = ['company' => $company->name, 'period' => 'All activity to '.now()->format('d M Y'), 'generated' => now()->format('d M Y')];
        switch ($slug) {
            case 'profit-and-loss':
                $rev = Invoice::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('net') - CreditNote::where('company_id', $cid)->sum('net');
                $cogs = Bill::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('net') - VendorCredit::where('company_id', $cid)->sum('net');
                $opex = Expense::where('company_id', $cid)->sum('net');
                return $base + ['title' => 'Profit and Loss', 'subtitle' => 'What the business earned and spent. Credit notes and vendor credits are netted in.', 'sections' => [[
                    'headers' => ['', 'Amount'],
                    'rows' => [
                        ['Revenue (sales net of VAT, less credit notes)', $this->money($rev)],
                        ['Cost of sales (purchases net of VAT, less vendor credits)', $this->money($cogs)],
                        ['Gross profit', $this->money($rev - $cogs), 'b'],
                        ['Operating expenses (net of VAT)', $this->money($opex)],
                        ['Net profit', $this->money($rev - $cogs - $opex), 'b'],
                    ],
                ]]];
            case 'trial-balance':
                $rows = JournalLine::whereHas('entry', fn ($q) => $q->where('company_id', $cid))
                    ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
                    ->selectRaw('accounts.name as name, SUM(journal_lines.debit) as d, SUM(journal_lines.credit) as c')
                    ->groupBy('accounts.name')->orderBy('accounts.name')->get()
                    ->map(fn ($r) => [$r->name, $this->money($r->d), $this->money($r->c)])->all();
                $td = JournalLine::whereHas('entry', fn ($q) => $q->where('company_id', $cid))->sum('debit');
                $tc = JournalLine::whereHas('entry', fn ($q) => $q->where('company_id', $cid))->sum('credit');
                $rows[] = ['Total', $this->money($td), $this->money($tc), 'b'];
                return $base + ['title' => 'Trial Balance', 'subtitle' => 'Debit and credit totals per account, straight from the journal. The two columns must match.', 'sections' => [[
                    'headers' => ['Account', 'Debit', 'Credit'], 'rows' => $rows,
                ]]];
            case 'general-ledger':
                $rows = [];
                $entries = JournalEntry::with('lines.account')->where('company_id', $cid)->orderBy('date')->orderBy('id')->get();
                foreach ($entries as $e) {
                    foreach ($e->lines as $l) {
                        $rows[] = [$e->date->format('d M Y'), $e->number, $l->account->name, $e->notes ?? $e->sourceLabel(), $l->debit > 0 ? $this->money($l->debit) : '', $l->credit > 0 ? $this->money($l->credit) : ''];
                    }
                }
                return $base + ['title' => 'General Ledger', 'subtitle' => 'Every journal entry and its lines, in date order.', 'sections' => [[
                    'headers' => ['Date', 'Journal', 'Account', 'Notes', 'Debit', 'Credit'], 'rows' => $rows,
                ]]];
            case 'account-transactions':
                $sections = [];
                $accounts = Account::where('company_id', $cid)->orderBy('type')->orderBy('name')->get();
                foreach ($accounts as $account) {
                    $lines = $account->lines()->with('entry')->get()->sortBy(fn ($l) => [$l->entry->date, $l->entry->id])->values();
                    if ($lines->isEmpty()) {
                        continue;
                    }
                    $rows = $lines->map(fn ($l) => [$l->entry->date->format('d M Y'), $l->entry->number, $l->description ?? '', $l->debit > 0 ? $this->money($l->debit) : '', $l->credit > 0 ? $this->money($l->credit) : ''])->all();
                    $rows[] = ['Balance', '', '', '', $this->money($account->balance()), 'b'];
                    $sections[] = ['heading' => $account->name.' ('.$account->type.')', 'headers' => ['Date', 'Journal', 'Description', 'Debit', 'Credit'], 'rows' => $rows];
                }
                return $base + ['title' => 'Account Transactions', 'subtitle' => 'Each account with its own journal lines and closing balance.', 'sections' => $sections];
            case 'balance-sheet':
                $byType = fn ($type) => Account::where('company_id', $cid)->where('type', $type)->get()
                    ->map(fn ($a) => [$a, $a->balance()])->filter(fn ($p) => abs($p[1]) > 0.004)->values();
                $assetRows = $byType('Asset')->map(fn ($p) => [$p[0]->name, $this->money($p[1])])->all();
                $assets = $byType('Asset')->sum(fn ($p) => $p[1]);
                $assetRows[] = ['Total assets', $this->money($assets), 'b'];
                $liabRows = $byType('Liability')->map(fn ($p) => [$p[0]->name, $this->money($p[1])])->all();
                $liab = $byType('Liability')->sum(fn ($p) => $p[1]);
                $equityRows = $byType('Equity')->map(fn ($p) => [$p[0]->name, $this->money($p[1])])->all();
                $equity = $byType('Equity')->sum(fn ($p) => $p[1]);
                $earnings = $byType('Income')->sum(fn ($p) => $p[1]) - $byType('Expense')->sum(fn ($p) => $p[1]);
                $equityRows[] = ['Current earnings (income less expenses)', $this->money($earnings)];
                $opening = $assets - $liab - $equity - $earnings;
                $equityRows[] = ['Opening balances and capital introduced', $this->money($opening)];
                $equityRows[] = ['Total liabilities and equity', $this->money($assets), 'b'];
                return $base + ['title' => 'Balance Sheet', 'subtitle' => 'Built from the live journal, so it always balances.', 'sections' => [
                    ['heading' => 'Assets', 'headers' => ['', 'Amount'], 'rows' => $assetRows],
                    ['heading' => 'Liabilities', 'headers' => ['', 'Amount'], 'rows' => array_merge($liabRows, [['Total liabilities', $this->money($liab), 'b']])],
                    ['heading' => 'Equity', 'headers' => ['', 'Amount'], 'rows' => $equityRows],
                ]];
            case 'vat-reconciliation':
                $rows = Tax::where('company_id', $cid)->get()->map(function ($t) use ($cid) {
                    $sNet = \App\Models\InvoiceLine::whereHas('invoice', fn ($q) => $q->where('company_id', $cid)->where('status', '!=', 'Draft'))->where('tax_id', $t->id)->sum('net_amount')
                        - \App\Models\CreditNoteLine::whereHas('creditNote', fn ($q) => $q->where('company_id', $cid))->where('tax_id', $t->id)->sum('net_amount');
                    $sVat = \App\Models\InvoiceLine::whereHas('invoice', fn ($q) => $q->where('company_id', $cid)->where('status', '!=', 'Draft'))->where('tax_id', $t->id)->sum('tax_amount')
                        - \App\Models\CreditNoteLine::whereHas('creditNote', fn ($q) => $q->where('company_id', $cid))->where('tax_id', $t->id)->sum('tax_amount');
                    $pNet = \App\Models\BillLine::whereHas('bill', fn ($q) => $q->where('company_id', $cid)->where('status', '!=', 'Draft'))->where('tax_id', $t->id)->sum('net_amount')
                        + Expense::where('company_id', $cid)->where('tax_id', $t->id)->sum('net')
                        - \App\Models\VendorCreditLine::whereHas('vendorCredit', fn ($q) => $q->where('company_id', $cid))->where('tax_id', $t->id)->sum('net_amount');
                    $pVat = \App\Models\BillLine::whereHas('bill', fn ($q) => $q->where('company_id', $cid)->where('status', '!=', 'Draft'))->where('tax_id', $t->id)->sum('tax_amount')
                        + Expense::where('company_id', $cid)->where('tax_id', $t->id)->sum('vat_amount')
                        - \App\Models\VendorCreditLine::whereHas('vendorCredit', fn ($q) => $q->where('company_id', $cid))->where('tax_id', $t->id)->sum('tax_amount');
                    return [$t->name, $this->money($sNet), $this->money($sVat), $this->money($pNet), $this->money($pVat)];
                })->all();
                return $base + ['title' => 'VAT Reconciliation', 'subtitle' => 'Output and input tax per tax rate, tied to the return boxes.', 'sections' => [[
                    'headers' => ['Tax', 'Sales net', 'Output VAT', 'Purchases net', 'Input VAT'], 'rows' => $rows,
                    'note' => 'Net VAT position: '.$this->money($this->netVat($cid)).' (output less input, all periods).',
                ]]];
            case 'vat-audit':
                $salesRows = [];
                foreach (Invoice::with(['contact', 'tax'])->where('company_id', $cid)->where('status', '!=', 'Draft')->orderBy('date')->get() as $i) {
                    $salesRows[] = [Carbon::parse($i->date)->format('d M Y'), 'Invoice', $i->number, $i->contact->name ?? '', $i->tax->name ?? 'Mixed lines', $this->money($i->net), $this->money($i->vat_amount)];
                }
                foreach (CreditNote::with('contact')->where('company_id', $cid)->orderBy('date')->get() as $n) {
                    $salesRows[] = [Carbon::parse($n->date)->format('d M Y'), 'Credit note', $n->number, $n->contact->name ?? '', $n->tax->name ?? 'Mixed lines', $this->money(-$n->net), $this->money(-$n->vat_amount)];
                }
                $purchRows = [];
                foreach (Bill::with(['contact', 'tax'])->where('company_id', $cid)->where('status', '!=', 'Draft')->orderBy('date')->get() as $b) {
                    $purchRows[] = [Carbon::parse($b->date)->format('d M Y'), 'Bill', $b->number, $b->contact->name ?? '', $b->tax->name ?? 'Mixed lines', $this->money($b->net), $this->money($b->vat_amount)];
                }
                foreach (Expense::with('tax')->where('company_id', $cid)->orderBy('date')->get() as $e) {
                    $purchRows[] = [Carbon::parse($e->date)->format('d M Y'), 'Expense', $e->number, $e->paid_to, $e->tax->name ?? 'No tax', $this->money($e->net), $this->money($e->vat_amount)];
                }
                foreach (VendorCredit::with('contact')->where('company_id', $cid)->orderBy('date')->get() as $v) {
                    $purchRows[] = [Carbon::parse($v->date)->format('d M Y'), 'Vendor credit', $v->number, $v->contact->name ?? '', $v->tax->name ?? 'Mixed lines', $this->money(-$v->net), $this->money(-$v->vat_amount)];
                }
                return $base + ['title' => 'VAT Audit Report', 'subtitle' => 'Every document carrying VAT, in date order, for an audit trail.', 'sections' => [
                    ['heading' => 'Sales side', 'headers' => ['Date', 'Type', 'Number', 'Party', 'Tax', 'Net', 'VAT'], 'rows' => $salesRows],
                    ['heading' => 'Purchases side', 'headers' => ['Date', 'Type', 'Number', 'Party', 'Tax', 'Net', 'VAT'], 'rows' => $purchRows],
                    ['headers' => ['', '', '', '', '', '', ''], 'rows' => [], 'note' => 'Net VAT position: '.$this->money($this->netVat($cid)).'.'],
                ]];
            case 'receivables-aging':
                return $base + $this->aging($cid, 'receivable');
            case 'payables-aging':
                return $base + $this->aging($cid, 'payable');
            case 'sales-by-customer':
                $rows = Invoice::with('contact')->where('company_id', $cid)->where('status', '!=', 'Draft')->get()
                    ->groupBy(fn ($i) => $i->contact->name ?? 'Unknown')
                    ->map(fn ($g, $name) => [$name, (string) $g->count(), $this->money($g->sum('net')), $this->money($g->sum('vat_amount')), $this->money($g->sum('gross'))])
                    ->sortByDesc(fn ($r) => $r[2])->values()->all();
                $rows[] = ['Total invoiced', '', $this->money(Invoice::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('net')), $this->money(Invoice::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('vat_amount')), $this->money(Invoice::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('gross')), 'b'];
                $rows[] = ['Less: credit notes', '', $this->money(-CreditNote::where('company_id', $cid)->sum('net')), $this->money(-CreditNote::where('company_id', $cid)->sum('vat_amount')), $this->money(-CreditNote::where('company_id', $cid)->sum('gross'))];
                return $base + ['title' => 'Sales by Customer', 'subtitle' => 'Invoiced totals per customer, with credit notes shown apart.', 'sections' => [[
                    'headers' => ['Customer', 'Invoices', 'Net', 'VAT', 'Gross'], 'rows' => $rows,
                ]]];
            case 'sales-by-item':
                $rows = \App\Models\InvoiceLine::whereHas('invoice', fn ($q) => $q->where('company_id', $cid)->where('status', '!=', 'Draft'))
                    ->with('item')->get()
                    ->groupBy(fn ($l) => $l->item->name ?? $l->description)
                    ->map(fn ($g, $name) => [$name, rtrim(rtrim(number_format($g->sum('quantity'), 2), '0'), '.'), $this->money($g->sum('net_amount')), $this->money($g->sum('tax_amount')), $this->money($g->sum('total_amount'))])
                    ->sortByDesc(fn ($r) => $r[2])->values()->all();
                return $base + ['title' => 'Sales by Item', 'subtitle' => 'Quantities and amounts per item or service, from invoice lines.', 'sections' => [[
                    'headers' => ['Item', 'Qty sold', 'Net', 'VAT', 'Total'], 'rows' => $rows,
                ]]];
            case 'purchases-by-vendor':
                $rows = Bill::with('contact')->where('company_id', $cid)->where('status', '!=', 'Draft')->get()
                    ->groupBy(fn ($b) => $b->contact->name ?? 'Unknown')
                    ->map(fn ($g, $name) => [$name, (string) $g->count(), $this->money($g->sum('net')), $this->money($g->sum('vat_amount')), $this->money($g->sum('gross'))])
                    ->sortByDesc(fn ($r) => $r[2])->values()->all();
                $rows[] = ['Total billed', '', $this->money(Bill::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('net')), $this->money(Bill::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('vat_amount')), $this->money(Bill::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('gross')), 'b'];
                $rows[] = ['Less: vendor credits', '', $this->money(-VendorCredit::where('company_id', $cid)->sum('net')), $this->money(-VendorCredit::where('company_id', $cid)->sum('vat_amount')), $this->money(-VendorCredit::where('company_id', $cid)->sum('gross'))];
                return $base + ['title' => 'Purchases by Vendor', 'subtitle' => 'Billed totals per supplier, with vendor credits shown apart.', 'sections' => [[
                    'headers' => ['Vendor', 'Bills', 'Net', 'VAT', 'Gross'], 'rows' => $rows,
                ]]];
            case 'expenses-by-category':
                $rows = Expense::where('company_id', $cid)->get()
                    ->groupBy('category')
                    ->map(fn ($g, $cat) => [$cat, (string) $g->count(), $this->money($g->sum('net')), $this->money($g->sum('vat_amount')), $this->money($g->sum('gross'))])
                    ->sortByDesc(fn ($r) => $r[4])->values()->all();
                $rows[] = ['Total', '', $this->money(Expense::where('company_id', $cid)->sum('net')), $this->money(Expense::where('company_id', $cid)->sum('vat_amount')), $this->money(Expense::where('company_id', $cid)->sum('gross')), 'b'];
                return $base + ['title' => 'Expenses by Category', 'subtitle' => 'Where the money went, grouped by category.', 'sections' => [[
                    'headers' => ['Category', 'Count', 'Net', 'VAT', 'Gross'], 'rows' => $rows,
                ]]];
            case 'cash-flow':
                $accountIds = BankAccount::where('company_id', $cid)->pluck('id');
                $tx = BankTransaction::whereIn('bank_account_id', $accountIds)->where('counted', true)->orderBy('date')->get();
                $in = $tx->where('amount', '>', 0)->sum('amount');
                $out = $tx->where('amount', '<', 0)->sum('amount');
                $closing = BankAccount::where('company_id', $cid)->sum('balance');
                $rows = $tx->map(fn ($t) => [$t->date->format('d M Y'), $t->description, $t->amount >= 0 ? $this->money($t->amount) : '', $t->amount < 0 ? $this->money(abs($t->amount)) : ''])->all();
                return $base + ['title' => 'Cash Flow', 'subtitle' => 'Counted bank movement only: categorized, matched and manual lines.', 'sections' => [
                    ['headers' => ['', 'Amount'], 'rows' => [
                        ['Opening balance', $this->money($closing - $in - $out)],
                        ['Money in', $this->money($in)],
                        ['Money out', $this->money(abs($out))],
                        ['Closing balance (bank accounts today)', $this->money($closing), 'b'],
                    ]],
                    ['heading' => 'Movements', 'headers' => ['Date', 'Description', 'Money in', 'Money out'], 'rows' => $rows],
                ]];
        }
        abort(404);
    }

    private function aging(int $cid, string $kind): array
    {
        $today = Carbon::today();
        $docs = $kind === 'receivable'
            ? Invoice::with('contact')->where('company_id', $cid)->whereNotIn('status', ['Draft', 'Paid'])->get()
            : Bill::with('contact')->where('company_id', $cid)->whereNotIn('status', ['Draft', 'Paid'])->get();
        $rows = $docs->groupBy(fn ($d) => $d->contact->name ?? 'Unknown')->map(function ($g) use ($today) {
            $b = [0, 0, 0, 0, 0];
            foreach ($g as $d) {
                $due = Carbon::parse($d->due_date ?? $d->date);
                $days = $today->diffInDays($due, false);
                $idx = $days >= 0 ? 0 : ($days >= -30 ? 1 : ($days >= -60 ? 2 : ($days >= -90 ? 3 : 4)));
                $b[$idx] += $d->balanceDue();
            }
            return [$g->first()->contact->name ?? 'Unknown', $this->money($b[0]), $this->money($b[1]), $this->money($b[2]), $this->money($b[3]), $this->money($b[4]), $this->money(array_sum($b))];
        })->values()->all();
        $total = $docs->sum(fn ($d) => $d->balanceDue());
        $rows[] = ['Total', '', '', '', '', '', $this->money($total), 'b'];
        $title = $kind === 'receivable' ? 'Receivables Aging' : 'Payables Aging';
        return ['title' => $title, 'subtitle' => 'Open balances by party and by how far past the due date they are.', 'sections' => [[
            'headers' => [$kind === 'receivable' ? 'Customer' : 'Vendor', 'Current', '1 to 30 days', '31 to 60 days', '61 to 90 days', 'Over 90 days', 'Total'], 'rows' => $rows,
        ]]];
    }

    public function show(string $slug)
    {
        return view('app.reports.show', ['report' => $this->build($slug), 'slug' => $slug]);
    }

    public function pdf(string $slug)
    {
        $report = $this->build($slug);
        return Pdf::loadView('app.reports.pdf', ['report' => $report])
            ->setPaper('a4')->download("mizan-{$slug}.pdf");
    }
}
