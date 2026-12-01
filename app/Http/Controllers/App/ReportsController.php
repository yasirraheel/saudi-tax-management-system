<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Bill;
use App\Models\Contact;
use App\Models\CreditNote;
use App\Models\DeliveryChallan;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Payment;
use App\Models\Quote;
use App\Models\RecurringProfile;
use App\Models\Tax;
use App\Models\VatReturn;
use App\Models\VendorCredit;
use App\Support\CurrentCompany;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;

class ReportsController extends Controller
{
    private function money($v) { return 'SAR '.number_format((float) $v, 2); }

    /**
     * The report catalog, grouped in folders the way an accountant
     * looks for them. Entries with an 'na' note name a subsystem
     * Mizan does not have yet; they are listed honestly instead of
     * being filled with invented numbers.
     */
    public static function catalog(): array
    {
        $r = fn (string $slug, string $title, string $desc, ?string $na = null) => ['slug' => $slug, 'title' => $title, 'desc' => $desc, 'na' => $na];
        return [
            ['name' => 'Business Overview', 'reports' => [
                $r('profit-and-loss', 'Profit and Loss', 'Revenue, costs and profit from live documents, credit notes included.'),
                $r('cash-flow', 'Cash Flow Statement', 'Counted bank movement, separated from accrual profit.'),
                $r('balance-sheet', 'Balance Sheet', 'Assets, liabilities and equity from the journal, always balanced.'),
                $r('business-ratios', 'Business Performance Ratios', 'Liquidity, margin and leverage ratios from the live books.'),
                $r('cash-flow-forecast', 'Cash Flow Forecasting', 'Expected money in and out for the next three months, from open documents and recurring expenses.'),
                $r('movement-of-equity', 'Movement of Equity', 'Capital and earnings movements per equity account.'),
            ]],
            ['name' => 'Sales', 'reports' => [
                $r('sales-by-customer', 'Sales by Customer', 'Invoiced totals per customer, credit notes shown apart.'),
                $r('sales-by-item', 'Sales by Item', 'Quantities and amounts per item and service sold.'),
                $r('sales-by-salesperson', 'Sales by Salesperson', 'Invoiced totals per salesperson named on the invoice.'),
                $r('sales-summary', 'Sales Summary', 'Invoiced totals per month.'),
                $r('sales-channel-sync', 'Sales Channel Integrations Sync Summary', 'Sync state of connected sales channels.', 'Mizan does not connect to external sales channels.'),
            ]],
            ['name' => 'Receivables', 'reports' => [
                $r('receivables-aging', 'AR Aging Summary', 'Who owes you and how late it is, grouped by customer.'),
                $r('ar-aging-details', 'AR Aging Details', 'Every open invoice with its age and balance due.'),
                $r('invoice-details', 'Invoice Details', 'Every invoice with status and totals.'),
                $r('delivery-challan-details', 'Delivery Challan Details', 'Every delivery challan with status and totals.'),
                $r('quote-details', 'Quote Details', 'Every quote with status and totals.'),
                $r('quote-item-details', 'Quote Item Details', 'Quantities and amounts per item across quotes.'),
                $r('customer-balance-summary', 'Customer Balance Summary', 'Invoiced, paid, credited and still due, per customer.'),
                $r('receivable-summary', 'Receivable Summary', 'Open receivables grouped by invoice status.'),
                $r('receivable-details', 'Receivable Details', 'Every non draft invoice with what was paid and what is left.'),
            ]],
            ['name' => 'Retention', 'reports' => [
                $r('renewal-failures', 'Renewal Failures', 'Failed subscription renewals.', 'Subscription billing lives on the platform side, outside company books.'),
            ]],
            ['name' => 'Payments Received', 'reports' => [
                $r('payments-received', 'Payments Received', 'Every customer payment, its allocations and its unused part.'),
                $r('time-to-get-paid', 'Time to Get Paid', 'How long customers take to pay, per customer.'),
                $r('credit-note-details', 'Credit Note Details', 'Every credit note with its applied and open amounts.'),
                $r('payments-refund-history', 'Refund History', 'Refunds given to customers.', 'Mizan keeps no refund records; a wrong payment is deleted and recorded again.'),
            ]],
            ['name' => 'Recurring Invoices', 'reports' => [
                $r('recurring-invoice-details', 'Recurring Invoice Details', 'Invoice profiles, their rhythm and what they generated.'),
            ]],
            ['name' => 'Payables', 'reports' => [
                $r('vendor-balance-summary', 'Vendor Balance Summary', 'Billed, paid, credited and still due, per vendor.'),
                $r('payables-aging', 'AP Aging Summary', 'Who you owe and how late it is, grouped by vendor.'),
                $r('ap-aging-details', 'AP Aging Details', 'Every open bill with its age and balance due.'),
                $r('bill-details', 'Bill Details', 'Every bill with status and totals.'),
                $r('vendor-credit-details', 'Vendor Credit Details', 'Every vendor credit with its applied and open amounts.'),
                $r('payments-made', 'Payments Made', 'Every vendor payment, its allocations and its unused part.'),
                $r('payables-refund-history', 'Refund History', 'Refunds received from vendors.', 'Mizan keeps no refund records; a wrong payment is deleted and recorded again.'),
                $r('payable-summary', 'Payable Summary', 'Open payables grouped by bill status.'),
                $r('payable-details', 'Payable Details', 'Every non draft bill with what was paid and what is left.'),
            ]],
            ['name' => 'Purchases and Expenses', 'reports' => [
                $r('purchases-by-vendor', 'Purchases by Vendor', 'Billed totals per supplier, vendor credits shown apart.'),
                $r('purchases-by-item', 'Purchases by Item', 'Quantities and amounts per item, from bill lines.'),
                $r('expense-details', 'Expense Details', 'Every expense with account, vendor and totals.'),
                $r('expenses-by-category', 'Expenses by Category', 'Where the money went, grouped by expense account.'),
                $r('expenses-by-customer', 'Expenses by Customer', 'Billable expenses grouped by the customer they belong to.'),
                $r('expenses-by-project', 'Expenses by Project', 'Expenses grouped by the project they were booked against.'),
                $r('expenses-by-employee', 'Expenses by Employee', 'Expenses grouped by employee.', 'Mizan keeps no employee records.'),
                $r('billable-expense-details', 'Billable Expense Details', 'Every expense marked billable to a customer.'),
            ]],
            ['name' => 'Taxes', 'reports' => [
                $r('tax-returns', 'Tax Returns', 'Your saved VAT returns with their net position and status.'),
                $r('vat-audit', 'VAT Audit Report', 'Every document carrying VAT, ready for an audit trail.'),
                $r('vat-reconciliation', 'VAT Reconciliation', 'Output and input tax per tax rate, tied to the return boxes.'),
            ]],
            ['name' => 'Banking', 'reports' => [
                $r('reconciliation-status', 'Reconciliation Status', 'Per account: counted and reconciled movement against the book balance.'),
            ]],
            ['name' => 'Projects and Timesheet', 'reports' => [
                $r('timesheet-details', 'Timesheet Details', 'Every logged time entry with project, task and user.'),
                $r('timesheet-profitability', 'Timesheet Profitability Summary', 'Billed value against staff cost, per project.'),
                $r('project-summary', 'Project Summary', 'Projects with hours, billed value and booked expenses.'),
                $r('project-details', 'Project Details', 'Every project with its billing method, budgets and logged hours.'),
                $r('projects-cost-summary', 'Projects Cost Summary', 'Expenses and staff time cost booked against projects.'),
                $r('projects-revenue-summary', 'Projects Revenue Summary', 'Billed value against the revenue budget, per project.'),
                $r('projects-performance-summary', 'Projects Performance Summary', 'Hours against budget and the billable share, per project.'),
            ]],
            ['name' => 'Accountant', 'reports' => [
                $r('account-transactions', 'Account Transactions', 'The ledger of each account on its own, with closing balances.'),
                $r('account-type-summary', 'Account Type Summary', 'Debit, credit and balance totals per account type.'),
                $r('general-ledger', 'General Ledger', 'Every journal entry and its lines, in date order.'),
                $r('detailed-general-ledger', 'Detailed General Ledger', 'Each account with a running balance after every line.'),
                $r('journal-report', 'Journal Report', 'Every journal entry with its debit and credit totals.'),
                $r('trial-balance', 'Trial Balance', 'Every account with its debit and credit totals from the journal.'),
            ]],
            ['name' => 'Budgets', 'reports' => [
                $r('budget-vs-actuals', 'Budget vs Actuals', 'The newest budget against real journal balances for its fiscal year.'),
            ]],
            ['name' => 'Currency', 'reports' => [
                $r('realized-gain-loss', 'Realized Gain or Loss', 'Exchange gains and losses already settled.', 'Mizan books are single currency (SAR), so there are no exchange differences.'),
                $r('unrealized-gain-loss', 'Unrealized Gain or Loss', 'Exchange gains and losses still open.', 'Mizan books are single currency (SAR), so there are no exchange differences.'),
            ]],
            ['name' => 'Activity', 'reports' => [
                $r('system-mails', 'System Mails', 'Mail the system sent.', 'Sent mail is not logged yet.'),
                $r('activity-logs', 'Activity Logs and Audit Trail', 'Who changed what, and when.', 'No audit trail is kept yet.'),
                $r('exception-report', 'Exception Report', 'Records that break the rules.', 'No exception tracking exists yet.'),
                $r('portal-activities', 'Portal Activities', 'What customers did in the portal.', 'The customer portal is not open yet.'),
                $r('customer-reviews', 'Customer Reviews', 'Reviews left by customers.', 'Mizan has no reviews feature.'),
                $r('api-usage', 'API Usage', 'Calls made against the API.', 'API usage is not metered yet.'),
            ]],
            ['name' => 'Automation', 'reports' => [
                $r('workflow-date-rules', 'Scheduled Date Based Workflow Rules', 'Date based workflow rules.', 'Mizan has no workflow automation engine.'),
                $r('workflow-time-actions', 'Scheduled Time Based Workflow Actions', 'Time based workflow actions.', 'Mizan has no workflow automation engine.'),
                $r('workflow-execution-logs', 'Workflow Execution Logs', 'Runs of workflow rules.', 'Mizan has no workflow automation engine.'),
            ]],
        ];
    }

    public static function liveSlugs(): array
    {
        $slugs = [];
        foreach (self::catalog() as $folder) {
            foreach ($folder['reports'] as $report) {
                if ($report['na'] === null) {
                    $slugs[] = $report['slug'];
                }
            }
        }
        return $slugs;
    }

    public function index(\Illuminate\Http\Request $request)
    {
        $cid = CurrentCompany::id();
        $folders = self::catalog();
        $active = $request->query('folder');
        if (! collect($folders)->contains('name', $active)) {
            $active = $folders[0]['name'];
        }
        $rev = Invoice::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('net') - CreditNote::where('company_id', $cid)->sum('net');
        $costs = Bill::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('net') - VendorCredit::where('company_id', $cid)->sum('net')
            + Expense::where('company_id', $cid)->sum('net');
        $figures = [
            'profit-and-loss' => [$this->money($rev - $costs), 'Net profit'],
            'balance-sheet' => [$this->money(Account::where('company_id', $cid)->where('type', 'Asset')->get()->sum(fn ($a) => $a->balance())), 'Total assets'],
            'trial-balance' => [JournalLine::whereHas('entry', fn ($q) => $q->where('company_id', $cid))->distinct('account_id')->count('account_id').' accounts', 'With activity'],
            'general-ledger' => [JournalEntry::where('company_id', $cid)->count().' entries', 'Posted'],
            'account-transactions' => [JournalLine::whereHas('entry', fn ($q) => $q->where('company_id', $cid))->count().' lines', 'Journal lines'],
            'vat-reconciliation' => [$this->money($this->netVat($cid)), 'Net VAT position'],
            'vat-audit' => [(Invoice::where('company_id', $cid)->count() + Bill::where('company_id', $cid)->count() + Expense::where('company_id', $cid)->count()).' documents', 'With tax'],
            'receivables-aging' => [$this->money(Invoice::where('company_id', $cid)->whereNotIn('status', ['Draft', 'Paid'])->get()->sum(fn ($i) => $i->balanceDue())), 'Open receivables'],
            'payables-aging' => [$this->money(Bill::where('company_id', $cid)->whereNotIn('status', ['Draft', 'Paid'])->get()->sum(fn ($b) => $b->balanceDue())), 'Open payables'],
            'sales-by-customer' => [$this->money(Invoice::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('net')), 'Invoiced net'],
            'sales-by-item' => [Invoice::where('company_id', $cid)->withCount('lines')->get()->sum('lines_count').' lines', 'Invoice lines'],
            'purchases-by-vendor' => [$this->money(Bill::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('net')), 'Billed net'],
            'expenses-by-category' => [$this->money(Expense::where('company_id', $cid)->sum('gross')), 'Total expenses'],
            'cash-flow' => [$this->money(BankAccount::where('company_id', $cid)->sum('balance')), 'Bank balances'],
        ];
        $liveCount = count(self::liveSlugs());
        return view('app.reports.index', ['folders' => $folders, 'active' => $active, 'figures' => $figures, 'net' => $rev - $costs, 'rev' => $rev, 'liveCount' => $liveCount]);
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
                return $base + ['title' => 'Cash Flow Statement', 'subtitle' => 'Counted bank movement only: categorized, matched and manual lines.', 'sections' => [
                    ['headers' => ['', 'Amount'], 'rows' => [
                        ['Opening balance', $this->money($closing - $in - $out)],
                        ['Money in', $this->money($in)],
                        ['Money out', $this->money(abs($out))],
                        ['Closing balance (bank accounts today)', $this->money($closing), 'b'],
                    ]],
                    ['heading' => 'Movements', 'headers' => ['Date', 'Description', 'Money in', 'Money out'], 'rows' => $rows],
                ]];
            case 'business-ratios':
                $revR = (float) Invoice::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('net') - (float) CreditNote::where('company_id', $cid)->sum('net');
                $cogsR = (float) Bill::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('net') - (float) VendorCredit::where('company_id', $cid)->sum('net');
                $opexR = (float) Expense::where('company_id', $cid)->sum('net');
                $profitR = $revR - $cogsR - $opexR;
                $assetsR = Account::where('company_id', $cid)->where('type', 'Asset')->get()->sum(fn ($a) => $a->balance());
                $liabR = Account::where('company_id', $cid)->where('type', 'Liability')->get()->sum(fn ($a) => $a->balance());
                $equityR = Account::where('company_id', $cid)->where('type', 'Equity')->get()->sum(fn ($a) => $a->balance()) + $profitR;
                $ratio = fn ($n, $d) => $d > 0.004 ? number_format($n / $d, 2) : 'n/a';
                $pct = fn ($n, $d) => $d > 0.004 ? number_format($n / $d * 100, 1).'%' : 'n/a';
                return $base + ['title' => 'Business Performance Ratios', 'subtitle' => 'Computed from the live journal balances and document totals. A ratio shows n/a when its base is zero.', 'sections' => [[
                    'headers' => ['Ratio', 'Value', 'Reading'],
                    'rows' => [
                        ['Current ratio (assets to liabilities)', $ratio($assetsR, $liabR), 'Above 1 means short term bills are covered by assets.'],
                        ['Gross margin', $pct($revR - $cogsR, $revR), 'Share of each sales riyal left after direct costs.'],
                        ['Net margin', $pct($profitR, $revR), 'Share of sales left as profit after all expenses.'],
                        ['Debt to equity', $ratio($liabR, $equityR), 'How much the business owes per riyal of owner capital.'],
                        ['Return on assets', $pct($profitR, $assetsR), 'Profit earned per riyal of assets in the business.'],
                    ],
                ]]];
            case 'movement-of-equity':
                $rowsE = [];
                $totD = $totC = 0.0;
                foreach (Account::where('company_id', $cid)->where('type', 'Equity')->orderBy('name')->get() as $a) {
                    $d = (float) $a->lines()->sum('debit');
                    $c = (float) $a->lines()->sum('credit');
                    $totD += $d; $totC += $c;
                    $rowsE[] = [$a->name, $this->money($d), $this->money($c), $this->money($a->balance())];
                }
                $earnE = Account::where('company_id', $cid)->where('type', 'Income')->get()->sum(fn ($a) => $a->balance())
                    - Account::where('company_id', $cid)->whereIn('type', ['Expense', 'Cost of Goods Sold', 'Other Expense'])->get()->sum(fn ($a) => $a->balance());
                $rowsE[] = ['Current earnings (income less expenses)', '', '', $this->money($earnE)];
                $equityBal = Account::where('company_id', $cid)->where('type', 'Equity')->get()->sum(fn ($a) => $a->balance());
                $rowsE[] = ['Total equity', $this->money($totD), $this->money($totC), $this->money($equityBal + $earnE), 'b'];
                return $base + ['title' => 'Movement of Equity', 'subtitle' => 'Every equity account with its total journal movement and balance, plus the current earnings.', 'sections' => [[
                    'headers' => ['Account', 'Debit', 'Credit', 'Balance'], 'rows' => $rowsE,
                ]]];
            case 'cash-flow-forecast':
                $rowsF = [];
                $bankNow = (float) BankAccount::where('company_id', $cid)->sum('balance');
                $running = $bankNow;
                for ($m = 0; $m < 3; $m++) {
                    $start = Carbon::today()->startOfMonth()->addMonths($m);
                    $end = (clone $start)->endOfMonth();
                    $inF = Invoice::where('company_id', $cid)->whereNotIn('status', ['Draft', 'Paid'])->whereBetween('due_date', [$start, $end])->get()->sum(fn ($i) => $i->balanceDue());
                    $outF = Bill::where('company_id', $cid)->whereNotIn('status', ['Draft', 'Paid'])->whereBetween('due_date', [$start, $end])->get()->sum(fn ($b) => $b->balanceDue());
                    $recExp = RecurringProfile::where('company_id', $cid)->where('type', 'expense')->where('status', 'Active')
                        ->whereBetween('next_run_on', [$start, $end])->sum('gross_amount');
                    $outF += (float) $recExp;
                    $running += $inF - $outF;
                    $rowsF[] = [$start->format('M Y'), $this->money($inF), $this->money($outF), $this->money($inF - $outF), $this->money($running)];
                }
                return $base + ['title' => 'Cash Flow Forecasting', 'subtitle' => 'Expected movement from the due dates of open invoices and bills, plus recurring expenses due. It assumes customers pay on their due date.', 'sections' => [
                    ['headers' => ['', 'Amount'], 'rows' => [['Bank balances today', $this->money($bankNow), 'b']]],
                    ['heading' => 'Next three months', 'headers' => ['Month', 'Expected in', 'Expected out', 'Net', 'Projected balance'], 'rows' => $rowsF],
                ]];
            case 'sales-by-salesperson':
                $rows = Invoice::with('contact')->where('company_id', $cid)->where('status', '!=', 'Draft')->get()
                    ->groupBy(fn ($i) => $i->salesperson ?: 'Not assigned')
                    ->map(fn ($g, $name) => [$name, (string) $g->count(), $this->money($g->sum('net')), $this->money($g->sum('vat_amount')), $this->money($g->sum('gross'))])
                    ->sortByDesc(fn ($r) => $r[2])->values()->all();
                $rows[] = ['Total', '', $this->money(Invoice::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('net')), $this->money(Invoice::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('vat_amount')), $this->money(Invoice::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('gross')), 'b'];
                return $base + ['title' => 'Sales by Salesperson', 'subtitle' => 'Invoiced totals per salesperson named on the invoice header.', 'sections' => [[
                    'headers' => ['Salesperson', 'Invoices', 'Net', 'VAT', 'Gross'], 'rows' => $rows,
                ]]];
            case 'sales-summary':
                $rows = Invoice::where('company_id', $cid)->where('status', '!=', 'Draft')->orderBy('date')->get()
                    ->groupBy(fn ($i) => Carbon::parse($i->date)->format('M Y'))
                    ->map(fn ($g, $name) => [$name, (string) $g->count(), $this->money($g->sum('net')), $this->money($g->sum('vat_amount')), $this->money($g->sum('gross'))])
                    ->values()->all();
                $rows[] = ['Total', '', $this->money(Invoice::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('net')), $this->money(Invoice::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('vat_amount')), $this->money(Invoice::where('company_id', $cid)->where('status', '!=', 'Draft')->sum('gross')), 'b'];
                return $base + ['title' => 'Sales Summary', 'subtitle' => 'Invoiced totals grouped by month.', 'sections' => [[
                    'headers' => ['Month', 'Invoices', 'Net', 'VAT', 'Gross'], 'rows' => $rows,
                ]]];
            case 'ar-aging-details':
            case 'ap-aging-details':
                $isAr = $slug === 'ar-aging-details';
                $docsA = $isAr
                    ? Invoice::with('contact')->where('company_id', $cid)->whereNotIn('status', ['Draft', 'Paid'])->orderBy('due_date')->get()
                    : Bill::with('contact')->where('company_id', $cid)->whereNotIn('status', ['Draft', 'Paid'])->orderBy('due_date')->get();
                $rowsA = $docsA->map(function ($d) {
                    $due = Carbon::parse($d->due_date ?? $d->date);
                    $days = (int) Carbon::today()->diffInDays($due, false);
                    $age = $days >= 0 ? 'Current' : (abs($days).' days overdue');
                    return [Carbon::parse($d->date)->format('d M Y'), $d->number, $d->contact->name ?? '', $due->format('d M Y'), $age, $this->money($d->gross), $this->money($d->balanceDue())];
                })->all();
                $rowsA[] = ['Total', '', '', '', '', '', $this->money($docsA->sum(fn ($d) => $d->balanceDue())), 'b'];
                return $base + ['title' => $isAr ? 'AR Aging Details' : 'AP Aging Details', 'subtitle' => 'Every open document with its due date, age and balance.', 'sections' => [[
                    'headers' => ['Date', $isAr ? 'Invoice' : 'Bill', $isAr ? 'Customer' : 'Vendor', 'Due date', 'Age', 'Amount', 'Balance due'], 'rows' => $rowsA,
                ]]];
            case 'invoice-details':
                $rows = Invoice::with('contact')->where('company_id', $cid)->orderBy('date')->get()
                    ->map(fn ($i) => [Carbon::parse($i->date)->format('d M Y'), $i->number, $i->contact->name ?? '', $i->status, $this->money($i->net), $this->money($i->vat_amount), $this->money($i->gross), $this->money($i->balanceDue())])->all();
                return $base + ['title' => 'Invoice Details', 'subtitle' => 'Every invoice, drafts included, with status and balance.', 'sections' => [[
                    'headers' => ['Date', 'Invoice', 'Customer', 'Status', 'Net', 'VAT', 'Gross', 'Balance due'], 'rows' => $rows,
                ]]];
            case 'bill-details':
                $rows = Bill::with('contact')->where('company_id', $cid)->orderBy('date')->get()
                    ->map(fn ($b) => [Carbon::parse($b->date)->format('d M Y'), $b->number, $b->contact->name ?? '', $b->status, $this->money($b->net), $this->money($b->vat_amount), $this->money($b->gross), $this->money($b->balanceDue())])->all();
                return $base + ['title' => 'Bill Details', 'subtitle' => 'Every bill, drafts included, with status and balance.', 'sections' => [[
                    'headers' => ['Date', 'Bill', 'Vendor', 'Status', 'Net', 'VAT', 'Gross', 'Balance due'], 'rows' => $rows,
                ]]];
            case 'receivable-details':
            case 'payable-details':
                $isAr = $slug === 'receivable-details';
                $docsD = $isAr
                    ? Invoice::with('contact')->where('company_id', $cid)->where('status', '!=', 'Draft')->orderBy('date')->get()
                    : Bill::with('contact')->where('company_id', $cid)->where('status', '!=', 'Draft')->orderBy('date')->get();
                $rowsD = $docsD->map(fn ($d) => [$d->number, $d->contact->name ?? '', Carbon::parse($d->date)->format('d M Y'), Carbon::parse($d->due_date ?? $d->date)->format('d M Y'), $this->money($d->gross), $this->money((float) $d->amount_paid + (float) $d->credit_applied), $this->money($d->balanceDue()), $d->status])->all();
                $rowsD[] = ['Total', '', '', '', $this->money($docsD->sum('gross')), $this->money($docsD->sum(fn ($d) => (float) $d->amount_paid + (float) $d->credit_applied)), $this->money($docsD->sum(fn ($d) => $d->balanceDue())), '', 'b'];
                return $base + ['title' => $isAr ? 'Receivable Details' : 'Payable Details', 'subtitle' => 'What each document was, what was settled against it, and what is left.', 'sections' => [[
                    'headers' => [$isAr ? 'Invoice' : 'Bill', $isAr ? 'Customer' : 'Vendor', 'Date', 'Due date', 'Amount', 'Settled', 'Balance due', 'Status'], 'rows' => $rowsD,
                ]]];
            case 'receivable-summary':
            case 'payable-summary':
                $isAr = $slug === 'receivable-summary';
                $docsS = $isAr
                    ? Invoice::where('company_id', $cid)->where('status', '!=', 'Draft')->get()
                    : Bill::where('company_id', $cid)->where('status', '!=', 'Draft')->get();
                $rowsS = $docsS->groupBy('status')
                    ->map(fn ($g, $status) => [$status, (string) $g->count(), $this->money($g->sum('gross')), $this->money($g->sum(fn ($d) => $d->balanceDue()))])
                    ->values()->all();
                $rowsS[] = ['Total', (string) $docsS->count(), $this->money($docsS->sum('gross')), $this->money($docsS->sum(fn ($d) => $d->balanceDue())), 'b'];
                return $base + ['title' => $isAr ? 'Receivable Summary' : 'Payable Summary', 'subtitle' => 'Open amounts grouped by document status.', 'sections' => [[
                    'headers' => ['Status', 'Count', 'Amount', 'Balance due'], 'rows' => $rowsS,
                ]]];
            case 'customer-balance-summary':
            case 'vendor-balance-summary':
                $isCust = $slug === 'customer-balance-summary';
                $contactsB = Contact::where('company_id', $cid)->whereIn('type', $isCust ? ['Customer', 'Both'] : ['Supplier', 'Both'])->orderBy('name')->get();
                $rowsB = [];
                foreach ($contactsB as $ct) {
                    $docsB = $isCust
                        ? Invoice::where('company_id', $cid)->where('contact_id', $ct->id)->where('status', '!=', 'Draft')->get()
                        : Bill::where('company_id', $cid)->where('contact_id', $ct->id)->where('status', '!=', 'Draft')->get();
                    if ($docsB->isEmpty() && $ct->unusedCredits() <= 0) {
                        continue;
                    }
                    $rowsB[] = [$ct->display_name ?: $ct->name, $this->money($docsB->sum('gross')), $this->money($docsB->sum('amount_paid')), $this->money($docsB->sum('credit_applied')), $this->money($docsB->sum(fn ($d) => $d->balanceDue())), $this->money($ct->unusedCredits())];
                }
                return $base + ['title' => $isCust ? 'Customer Balance Summary' : 'Vendor Balance Summary', 'subtitle' => 'Document totals, what was settled by payments and credits, the balance still open, and unused credit.', 'sections' => [[
                    'headers' => [$isCust ? 'Customer' : 'Vendor', 'Total documents', 'Paid', 'Credits applied', 'Balance due', 'Unused credit'], 'rows' => $rowsB,
                ]]];
            case 'delivery-challan-details':
                $rows = DeliveryChallan::with(['contact'])->withCount('lines')->where('company_id', $cid)->orderBy('date')->get()
                    ->map(fn ($ch) => [Carbon::parse($ch->date)->format('d M Y'), $ch->number, $ch->contact->name ?? '', $ch->status, (string) $ch->lines_count, $this->money($ch->gross)])->all();
                return $base + ['title' => 'Delivery Challan Details', 'subtitle' => 'Every delivery challan with status and value.', 'sections' => [[
                    'headers' => ['Date', 'Challan', 'Customer', 'Status', 'Lines', 'Total'], 'rows' => $rows,
                ]]];
            case 'quote-details':
                $rows = Quote::with('contact')->where('company_id', $cid)->orderBy('date')->get()
                    ->map(fn ($q) => [Carbon::parse($q->date)->format('d M Y'), $q->number, $q->contact->name ?? '', $q->expiry_date ? Carbon::parse($q->expiry_date)->format('d M Y') : '', $q->status, $this->money($q->gross)])->all();
                return $base + ['title' => 'Quote Details', 'subtitle' => 'Every quote with expiry, status and value.', 'sections' => [[
                    'headers' => ['Date', 'Quote', 'Customer', 'Expiry', 'Status', 'Total'], 'rows' => $rows,
                ]]];
            case 'quote-item-details':
                $rows = \App\Models\QuoteLine::whereHas('quote', fn ($q) => $q->where('company_id', $cid))
                    ->with('item')->get()
                    ->groupBy(fn ($l) => $l->item->name ?? $l->description)
                    ->map(fn ($g, $name) => [$name, rtrim(rtrim(number_format($g->sum('quantity'), 2), '0'), '.'), $this->money($g->sum('net_amount')), $this->money($g->sum('tax_amount')), $this->money($g->sum('total_amount'))])
                    ->sortByDesc(fn ($r) => $r[2])->values()->all();
                return $base + ['title' => 'Quote Item Details', 'subtitle' => 'Quantities and amounts per item across all quotes.', 'sections' => [[
                    'headers' => ['Item', 'Qty quoted', 'Net', 'VAT', 'Total'], 'rows' => $rows,
                ]]];
            case 'payments-received':
            case 'payments-made':
                $isRec = $slug === 'payments-received';
                $pays = Payment::with(['contact', 'allocations.invoice', 'allocations.bill'])->where('company_id', $cid)->where('type', $isRec ? 'received' : 'made')->orderBy('date')->get();
                $rowsP = $pays->map(function ($p) {
                    $docs = $p->allocations->map(fn ($a) => $a->invoice?->number ?? $a->bill?->number)->filter()->implode(', ');
                    return [Carbon::parse($p->date)->format('d M Y'), $p->number ?? (string) $p->id, $p->contact->name ?? '', $docs, $p->mode, $this->money($p->amount), $this->money($p->unused())];
                })->all();
                $rowsP[] = ['Total', '', '', '', '', $this->money($pays->sum('amount')), $this->money($pays->sum(fn ($p) => $p->unused())), 'b'];
                return $base + ['title' => $isRec ? 'Payments Received' : 'Payments Made', 'subtitle' => 'Every payment with the documents it settled and the part still unused.', 'sections' => [[
                    'headers' => ['Date', 'Payment #', $isRec ? 'Customer' : 'Vendor', 'Documents', 'Mode', 'Amount', 'Unused'], 'rows' => $rowsP,
                ]]];
            case 'time-to-get-paid':
                $paidInv = Invoice::with(['contact', 'allocations.payment'])->where('company_id', $cid)->where('status', 'Paid')->get();
                $byCust = [];
                foreach ($paidInv as $inv) {
                    $lastPay = $inv->allocations->map(fn ($a) => $a->payment?->date)->filter()->max();
                    if (! $lastPay) {
                        continue;
                    }
                    $days = (int) Carbon::parse($inv->date)->diffInDays(Carbon::parse($lastPay));
                    $byCust[$inv->contact->name ?? 'Unknown'][] = $days;
                }
                $rowsT = collect($byCust)->map(fn ($days, $name) => [$name, (string) count($days), number_format(array_sum($days) / count($days), 1).' days', min($days).' days', max($days).' days'])->values()->all();
                return $base + ['title' => 'Time to Get Paid', 'subtitle' => 'Days between the invoice date and its final payment, for invoices now fully paid.', 'sections' => [[
                    'headers' => ['Customer', 'Invoices paid', 'Average', 'Fastest', 'Slowest'], 'rows' => $rowsT,
                ]]];
            case 'credit-note-details':
            case 'vendor-credit-details':
                $isCn = $slug === 'credit-note-details';
                $notes = $isCn
                    ? CreditNote::with('contact')->where('company_id', $cid)->orderBy('date')->get()
                    : VendorCredit::with('contact')->where('company_id', $cid)->orderBy('date')->get();
                $rowsN = $notes->map(fn ($n) => [Carbon::parse($n->date)->format('d M Y'), $n->number, $n->contact->name ?? '', $n->reason ?? '', $n->status, $this->money($n->gross), $this->money($n->applied_amount), $this->money($n->balance())])->all();
                $rowsN[] = ['Total', '', '', '', '', $this->money($notes->sum('gross')), $this->money($notes->sum('applied_amount')), $this->money($notes->sum(fn ($n) => $n->balance())), 'b'];
                return $base + ['title' => $isCn ? 'Credit Note Details' : 'Vendor Credit Details', 'subtitle' => 'Every credit with the part applied to documents and the part still open.', 'sections' => [[
                    'headers' => ['Date', 'Number', $isCn ? 'Customer' : 'Vendor', 'Reason', 'Status', 'Amount', 'Applied', 'Open'], 'rows' => $rowsN,
                ]]];
            case 'recurring-invoice-details':
                $rows = RecurringProfile::with('contact')->where('company_id', $cid)->where('type', 'invoice')->orderBy('name')->get()
                    ->map(fn ($p) => [$p->name, $p->contact->name ?? '', 'Every '.$p->frequency_every.' '.$p->frequency_unit, $p->next_run_on ? Carbon::parse($p->next_run_on)->format('d M Y') : '', (string) $p->occurrences_done, $p->last_document_number ?? '', $p->status])->all();
                return $base + ['title' => 'Recurring Invoice Details', 'subtitle' => 'Invoice profiles with their rhythm, next run and what they have generated so far.', 'sections' => [[
                    'headers' => ['Profile', 'Customer', 'Frequency', 'Next run', 'Generated', 'Last invoice', 'Status'], 'rows' => $rows,
                ]]];
            case 'purchases-by-item':
                $rows = \App\Models\BillLine::whereHas('bill', fn ($q) => $q->where('company_id', $cid)->where('status', '!=', 'Draft'))
                    ->with('item')->get()
                    ->groupBy(fn ($l) => $l->item->name ?? $l->description)
                    ->map(fn ($g, $name) => [$name, rtrim(rtrim(number_format($g->sum('quantity'), 2), '0'), '.'), $this->money($g->sum('net_amount')), $this->money($g->sum('tax_amount')), $this->money($g->sum('total_amount'))])
                    ->sortByDesc(fn ($r) => $r[2])->values()->all();
                return $base + ['title' => 'Purchases by Item', 'subtitle' => 'Quantities and amounts per item or service, from bill lines.', 'sections' => [[
                    'headers' => ['Item', 'Qty bought', 'Net', 'VAT', 'Total'], 'rows' => $rows,
                ]]];
            case 'expense-details':
                $rows = Expense::with(['account', 'vendor'])->where('company_id', $cid)->orderBy('date')->get()
                    ->map(fn ($e) => [Carbon::parse($e->date)->format('d M Y'), $e->number, $e->account->name ?? $e->category, $e->vendor->name ?? $e->paid_to, $e->reference ?? '', $e->status, $this->money($e->net), $this->money($e->vat_amount), $this->money($e->gross)])->all();
                $rows[] = ['Total', '', '', '', '', '', $this->money(Expense::where('company_id', $cid)->sum('net')), $this->money(Expense::where('company_id', $cid)->sum('vat_amount')), $this->money(Expense::where('company_id', $cid)->sum('gross')), 'b'];
                return $base + ['title' => 'Expense Details', 'subtitle' => 'Every expense with its account, vendor and tax split.', 'sections' => [[
                    'headers' => ['Date', 'Number', 'Account', 'Vendor', 'Reference', 'Status', 'Net', 'VAT', 'Gross'], 'rows' => $rows,
                ]]];
            case 'expenses-by-customer':
                $rows = Expense::with('customer')->where('company_id', $cid)->whereNotNull('customer_id')->get()
                    ->groupBy(fn ($e) => $e->customer->name ?? 'Unknown')
                    ->map(fn ($g, $name) => [$name, (string) $g->count(), $this->money($g->sum('net')), $this->money($g->sum('vat_amount')), $this->money($g->sum('gross'))])
                    ->sortByDesc(fn ($r) => $r[2])->values()->all();
                return $base + ['title' => 'Expenses by Customer', 'subtitle' => 'Only expenses marked billable to a customer, grouped by that customer.', 'sections' => [[
                    'headers' => ['Customer', 'Expenses', 'Net', 'VAT', 'Gross'], 'rows' => $rows,
                ]]];
            case 'billable-expense-details':
                $rows = Expense::with(['customer', 'account'])->where('company_id', $cid)->whereNotNull('customer_id')->orderBy('date')->get()
                    ->map(fn ($e) => [Carbon::parse($e->date)->format('d M Y'), $e->number, $e->customer->name ?? '', $e->account->name ?? $e->category, $e->status, $this->money($e->gross)])->all();
                return $base + ['title' => 'Billable Expense Details', 'subtitle' => 'Every expense that will be charged on to a customer.', 'sections' => [[
                    'headers' => ['Date', 'Number', 'Customer', 'Account', 'Status', 'Amount'], 'rows' => $rows,
                ]]];
            case 'tax-returns':
                $rows = VatReturn::where('company_id', $cid)->orderByDesc('period_start')->get()
                    ->map(fn ($v) => [$v->period, Carbon::parse($v->period_start)->format('d M Y'), Carbon::parse($v->period_end)->format('d M Y'), $this->money($v->output_vat), $this->money($v->input_vat), $this->money($v->net_due), $v->status])->all();
                return $base + ['title' => 'Tax Returns', 'subtitle' => 'The VAT returns you saved in Mizan, newest first. Live period figures are on the VAT Return page.', 'sections' => [[
                    'headers' => ['Period', 'From', 'To', 'Output VAT', 'Input VAT', 'Net due', 'Status'], 'rows' => $rows,
                    'note' => $rows === [] ? 'No returns saved yet. Open the VAT Return page to prepare the first one.' : null,
                ]]];
            case 'reconciliation-status':
                $rows = [];
                foreach (BankAccount::where('company_id', $cid)->orderBy('bank_name')->get() as $acc) {
                    $txA = BankTransaction::where('bank_account_id', $acc->id);
                    $countedIn = (clone $txA)->where('counted', true)->where('amount', '>', 0)->sum('amount');
                    $countedOut = (clone $txA)->where('counted', true)->where('amount', '<', 0)->sum('amount');
                    $rows[] = [$acc->bank_name, $this->money($acc->opening_balance), $this->money($countedIn), $this->money(abs($countedOut)), $this->money($acc->balance), (string) (clone $txA)->where('counted', false)->count(), (string) (clone $txA)->whereNotNull('reconciled_at')->count()];
                }
                return $base + ['title' => 'Reconciliation Status', 'subtitle' => 'Per bank account: opening balance, counted movement, book balance, lines still uncategorized, and lines already reconciled.', 'sections' => [[
                    'headers' => ['Account', 'Opening', 'Counted in', 'Counted out', 'Book balance', 'Uncounted lines', 'Reconciled lines'], 'rows' => $rows,
                ]]];
            case 'account-type-summary':
                $rowsY = [];
                foreach (['Asset', 'Liability', 'Equity', 'Income', 'Expense', 'Cost of Goods Sold', 'Other Income', 'Other Expense'] as $type) {
                    $accs = Account::where('company_id', $cid)->where('type', $type)->get();
                    if ($accs->isEmpty()) {
                        continue;
                    }
                    $ids = $accs->pluck('id');
                    $dY = (float) JournalLine::whereIn('account_id', $ids)->sum('debit');
                    $cY = (float) JournalLine::whereIn('account_id', $ids)->sum('credit');
                    $rowsY[] = [$type, (string) $accs->count(), $this->money($dY), $this->money($cY), $this->money($accs->sum(fn ($a) => $a->balance()))];
                }
                return $base + ['title' => 'Account Type Summary', 'subtitle' => 'Journal totals and balances grouped by account type.', 'sections' => [[
                    'headers' => ['Account type', 'Accounts', 'Debit', 'Credit', 'Balance'], 'rows' => $rowsY,
                ]]];
            case 'detailed-general-ledger':
                $sectionsL = [];
                foreach (Account::where('company_id', $cid)->orderBy('type')->orderBy('name')->get() as $account) {
                    $linesL = $account->lines()->with('entry')->get()->sortBy(fn ($l) => [$l->entry->date, $l->entry->id])->values();
                    if ($linesL->isEmpty()) {
                        continue;
                    }
                    $bal = 0.0;
                    $rowsL = [];
                    foreach ($linesL as $l) {
                        $bal += (float) $l->debit - (float) $l->credit;
                        $rowsL[] = [$l->entry->date->format('d M Y'), $l->entry->number, $l->description ?? '', $l->debit > 0 ? $this->money($l->debit) : '', $l->credit > 0 ? $this->money($l->credit) : '', $this->money($bal)];
                    }
                    $sectionsL[] = ['heading' => $account->name.' ('.$account->type.')', 'headers' => ['Date', 'Journal', 'Description', 'Debit', 'Credit', 'Balance'], 'rows' => $rowsL];
                }
                return $base + ['title' => 'Detailed General Ledger', 'subtitle' => 'Every account with a running balance after each journal line.', 'sections' => $sectionsL];
            case 'timesheet-details':
                $rows = \App\Models\Timesheet::with(['project', 'task', 'user'])->where('company_id', $cid)->orderByDesc('date')->get()
                    ->map(fn ($t) => [$t->date->format('d M Y'), $t->project->name ?? '', $t->task->name ?? '', $t->user->name ?? '', intdiv($t->minutes, 60).':'.str_pad((string) ($t->minutes % 60), 2, '0', STR_PAD_LEFT), $t->billingStatus(), $t->notes ?? ''])->all();
                return $base + ['title' => 'Timesheet Details', 'subtitle' => 'Every time entry, newest first.', 'sections' => [[
                    'headers' => ['Date', 'Project', 'Task', 'User', 'Time', 'Status', 'Notes'], 'rows' => $rows,
                ]]];
            case 'project-summary':
            case 'project-details':
                $projects = \App\Models\Project::with('contact')->where('company_id', $cid)->orderBy('name')->get();
                if ($slug === 'project-summary') {
                    $rowsPr = $projects->map(function ($p) use ($cid) {
                        $exp = Expense::where('company_id', $cid)->where('project_id', $p->id)->sum('gross');
                        return [$p->name, $p->contact->name ?? '', $p->status, number_format($p->totalMinutes() / 60, 2), $this->money($p->billedValue()), $this->money($exp), $this->money($p->billedValue() - (float) $exp)];
                    })->all();
                    return $base + ['title' => 'Project Summary', 'subtitle' => 'Hours, billed value under each billing method, and expenses booked to the project.', 'sections' => [[
                        'headers' => ['Project', 'Customer', 'Status', 'Hours', 'Billed value', 'Expenses', 'Net'], 'rows' => $rowsPr,
                    ]]];
                }
                $rowsPr = $projects->map(fn ($p) => [$p->name, $p->code ?? '', $p->contact->name ?? '', $p->billing_method, $p->hours_budget ? number_format($p->hours_budget, 2) : '', number_format($p->totalMinutes() / 60, 2), $this->money($p->billedValue()), $p->status])->all();
                return $base + ['title' => 'Project Details', 'subtitle' => 'Every project with its billing setup and progress.', 'sections' => [[
                    'headers' => ['Project', 'Code', 'Customer', 'Billing method', 'Hours budget', 'Hours logged', 'Value', 'Status'], 'rows' => $rowsPr,
                ]]];
            case 'timesheet-profitability':
            case 'projects-cost-summary':
            case 'projects-revenue-summary':
            case 'projects-performance-summary':
                $projects = \App\Models\Project::with('contact')->where('company_id', $cid)->orderBy('name')->get();
                $staffCost = function ($p) {
                    $rates = $p->users()->pluck('hourly_rate', 'user_id');
                    return (float) $p->timesheets()->get()->sum(fn ($t) => $t->minutes / 60 * (float) ($rates[$t->user_id] ?? 0));
                };
                if ($slug === 'timesheet-profitability') {
                    $rowsPr = $projects->map(fn ($p) => [$p->name, number_format($p->totalMinutes() / 60, 2), $this->money($p->billedValue()), $this->money($staffCost($p)), $this->money($p->billedValue() - $staffCost($p))])->all();
                    return $base + ['title' => 'Timesheet Profitability Summary', 'subtitle' => 'What the logged time is worth against what the people cost, at the rates set on each project.', 'sections' => [[
                        'headers' => ['Project', 'Hours', 'Billed value', 'Staff cost', 'Profit'], 'rows' => $rowsPr,
                    ]]];
                }
                if ($slug === 'projects-cost-summary') {
                    $rowsPr = $projects->map(function ($p) use ($cid, $staffCost) {
                        $exp = (float) Expense::where('company_id', $cid)->where('project_id', $p->id)->sum('gross');
                        return [$p->name, $this->money($exp), $this->money($staffCost($p)), $this->money($exp + $staffCost($p))];
                    })->all();
                    return $base + ['title' => 'Projects Cost Summary', 'subtitle' => 'Expenses booked to the project plus the staff time cost.', 'sections' => [[
                        'headers' => ['Project', 'Expenses', 'Staff time cost', 'Total cost'], 'rows' => $rowsPr,
                    ]]];
                }
                if ($slug === 'projects-revenue-summary') {
                    $rowsPr = $projects->map(fn ($p) => [$p->name, $this->money($p->revenue_budget ?? 0), $this->money($p->billedValue()), $this->money($p->billedValue() - (float) ($p->revenue_budget ?? 0))])->all();
                    return $base + ['title' => 'Projects Revenue Summary', 'subtitle' => 'Billed value against the revenue budget set on the project.', 'sections' => [[
                        'headers' => ['Project', 'Revenue budget', 'Billed value', 'Difference'], 'rows' => $rowsPr,
                    ]]];
                }
                $rowsPr = $projects->map(function ($p) {
                    $entries = $p->timesheets()->get();
                    $total = (int) $entries->sum('minutes');
                    $billable = (int) $entries->where('billable', true)->sum('minutes');
                    $share = $total > 0 ? number_format($billable / $total * 100, 1).'%' : 'n/a';
                    $used = $p->hours_budget ? number_format($total / 60 / (float) $p->hours_budget * 100, 1).'%' : 'n/a';
                    return [$p->name, number_format($total / 60, 2), $p->hours_budget ? number_format($p->hours_budget, 2) : '', $used, $share];
                })->all();
                return $base + ['title' => 'Projects Performance Summary', 'subtitle' => 'How much of the hours budget is used, and how much of the time is billable.', 'sections' => [[
                    'headers' => ['Project', 'Hours logged', 'Hours budget', 'Budget used', 'Billable share'], 'rows' => $rowsPr,
                ]]];
            case 'budget-vs-actuals':
                $budget = \App\Models\Budget::where('company_id', $cid)->orderByDesc('fiscal_year')->orderByDesc('id')->first();
                if (! $budget) {
                    return $base + ['title' => 'Budget vs Actuals', 'subtitle' => 'No budget exists yet. Create one under Accountant, Budgets.', 'sections' => [[
                        'headers' => ['Account', 'Budget', 'Actual', 'Difference'], 'rows' => [], 'note' => 'Nothing to compare yet.',
                    ]]];
                }
                $year = (int) $budget->fiscal_year;
                $rowsBg = [];
                foreach (Account::where('company_id', $cid)->orderBy('type')->orderBy('name')->get() as $a) {
                    $planned = $budget->totalFor($a->id);
                    if ($planned == 0) {
                        continue;
                    }
                    $linesY = JournalLine::where('account_id', $a->id)->whereHas('entry', fn ($q) => $q->where('company_id', $cid)->whereYear('date', $year));
                    $dY = (float) (clone $linesY)->sum('debit');
                    $cY = (float) (clone $linesY)->sum('credit');
                    $actual = in_array($a->type, ['Asset', 'Expense'], true) ? $dY - $cY : $cY - $dY;
                    $rowsBg[] = [$a->name.' ('.$a->type.')', $this->money($planned), $this->money($actual), $this->money($actual - $planned)];
                }
                return $base + ['title' => 'Budget vs Actuals', 'subtitle' => 'Budget "'.$budget->name.'" ('.$year.') against the real journal balances of that year.', 'sections' => [[
                    'headers' => ['Account', 'Budget', 'Actual', 'Difference'], 'rows' => $rowsBg,
                ]]];
            case 'expenses-by-project':
                $rows = Expense::with('project')->where('company_id', $cid)->whereNotNull('project_id')->get()
                    ->groupBy(fn ($e) => $e->project->name ?? 'Unknown project')
                    ->map(fn ($g, $name) => [$name, (string) $g->count(), $this->money($g->sum('net')), $this->money($g->sum('vat_amount')), $this->money($g->sum('gross'))])
                    ->sortByDesc(fn ($r) => $r[2])->values()->all();
                $unassigned = Expense::where('company_id', $cid)->whereNull('project_id')->count();
                return $base + ['title' => 'Expenses by Project', 'subtitle' => 'Expenses booked against a project, grouped by that project.', 'sections' => [[
                    'headers' => ['Project', 'Expenses', 'Net', 'VAT', 'Gross'], 'rows' => $rows,
                    'note' => $unassigned > 0 ? $unassigned.' expenses have no project and are not in this report.' : null,
                ]]];
            case 'journal-report':
                $rows = JournalEntry::with('lines')->where('company_id', $cid)->orderBy('date')->orderBy('id')->get()
                    ->map(fn ($e) => [$e->date->format('d M Y'), $e->number, $e->sourceLabel(), $e->notes ?? '', $this->money($e->lines->sum('debit')), $this->money($e->lines->sum('credit'))])->all();
                $rows[] = ['Total', '', '', '', $this->money(JournalLine::whereHas('entry', fn ($q) => $q->where('company_id', $cid))->sum('debit')), $this->money(JournalLine::whereHas('entry', fn ($q) => $q->where('company_id', $cid))->sum('credit')), 'b'];
                return $base + ['title' => 'Journal Report', 'subtitle' => 'Every journal entry with its totals. Debits and credits must match on every row.', 'sections' => [[
                    'headers' => ['Date', 'Journal', 'Source', 'Notes', 'Debit', 'Credit'], 'rows' => $rows,
                ]]];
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
        $title = $kind === 'receivable' ? 'AR Aging Summary' : 'AP Aging Summary';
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
