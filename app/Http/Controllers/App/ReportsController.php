<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\BankTransaction;
use App\Models\Bill;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\Tax;
use App\Support\CurrentCompany;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;

class ReportsController extends Controller
{
    private function money($v) { return 'SAR '.number_format((float) $v, 2); }

    public function index()
    {
        $cid = CurrentCompany::id();
        $rev = Invoice::where('company_id', $cid)->sum('net');
        $net = $rev - Bill::where('company_id', $cid)->sum('net') - Expense::where('company_id', $cid)->sum('net');
        $cards = [
            ['slug' => 'profit-and-loss', 'title' => 'Profit and Loss', 'desc' => 'Revenue, costs and profit for the period, from live entries.', 'figure' => $this->money($net), 'label' => 'Net profit'],
            ['slug' => 'balance-sheet', 'title' => 'Balance Sheet', 'desc' => 'Assets, liabilities and equity at any date, always balanced.', 'figure' => $this->money(JournalEntry::where('company_id', $cid)->sum('debit')), 'label' => 'Total debits posted'],
            ['slug' => 'trial-balance', 'title' => 'Trial Balance', 'desc' => 'Every account with its debit and credit totals for the period.', 'figure' => JournalEntry::where('company_id', $cid)->distinct('account')->count('account').' accounts', 'label' => 'In the ledger'],
            ['slug' => 'general-ledger', 'title' => 'General Ledger', 'desc' => 'Full movement on every account, entry by entry.', 'figure' => JournalEntry::where('company_id', $cid)->count().' entries', 'label' => 'Posted this period'],
            ['slug' => 'vat-reconciliation', 'title' => 'VAT Reconciliation', 'desc' => 'Return boxes traced back to the invoices and bills behind them.', 'figure' => $this->money(Invoice::where('company_id', $cid)->sum('vat_amount') - Bill::where('company_id', $cid)->sum('vat_amount')), 'label' => 'Net VAT position'],
            ['slug' => 'receivables-aging', 'title' => 'Receivables Aging', 'desc' => 'Who owes you, grouped by how late it is.', 'figure' => $this->money(Invoice::where('company_id', $cid)->sum('gross')), 'label' => 'Open receivables'],
            ['slug' => 'cash-flow', 'title' => 'Cash Flow', 'desc' => 'Money in and money out, separated from accrual profit.', 'figure' => $this->money(BankTransaction::where('company_id', $cid)->sum('amount')), 'label' => 'Net bank movement'],
        ];
        return view('app.reports.index', ['cards' => $cards, 'net' => $net, 'rev' => $rev]);
    }

    private function build(string $slug): array
    {
        $cid = CurrentCompany::id();
        $company = CurrentCompany::get();
        $base = ['company' => $company->name, 'period' => 'Q3 2026 · Jul to Sep 2026', 'generated' => now()->format('d M Y')];
        switch ($slug) {
            case 'profit-and-loss':
                $rev = Invoice::where('company_id', $cid)->sum('net');
                $cogs = Bill::where('company_id', $cid)->sum('net');
                $opex = Expense::where('company_id', $cid)->sum('net');
                return $base + ['title' => 'Profit and Loss', 'subtitle' => 'What the business earned and spent in the period.', 'sections' => [[
                    'headers' => ['', 'Amount'],
                    'rows' => [
                        ['Revenue (sales, net of VAT)', $this->money($rev)],
                        ['Cost of sales (purchases, net of VAT)', $this->money($cogs)],
                        ['Gross profit', $this->money($rev - $cogs), 'b'],
                        ['Operating expenses', $this->money($opex)],
                        ['Net profit', $this->money($rev - $cogs - $opex), 'b'],
                    ],
                ]]];
            case 'trial-balance':
                $rows = JournalEntry::where('company_id', $cid)->selectRaw('account, SUM(debit) as d, SUM(credit) as c')
                    ->groupBy('account')->orderBy('account')->get()
                    ->map(fn ($r) => [$r->account, $this->money($r->d), $this->money($r->c)])->all();
                $td = JournalEntry::where('company_id', $cid)->sum('debit');
                $tc = JournalEntry::where('company_id', $cid)->sum('credit');
                $rows[] = ['Total', $this->money($td), $this->money($tc), 'b'];
                return $base + ['title' => 'Trial Balance', 'subtitle' => 'Debit and credit totals per account. The two columns must match.', 'sections' => [[
                    'headers' => ['Account', 'Debit', 'Credit'], 'rows' => $rows,
                ]]];
            case 'general-ledger':
                $rows = JournalEntry::where('company_id', $cid)->orderBy('date')->get()
                    ->map(fn ($j) => [$j->date, $j->account, $j->reference, $this->money($j->debit), $this->money($j->credit)])->all();
                return $base + ['title' => 'General Ledger', 'subtitle' => 'Every posted journal entry, in date order.', 'sections' => [[
                    'headers' => ['Date', 'Account', 'Reference', 'Debit', 'Credit'], 'rows' => $rows,
                ]]];
            case 'balance-sheet':
                $sums = JournalEntry::where('company_id', $cid)->selectRaw('account, SUM(debit) - SUM(credit) as bal')
                    ->groupBy('account')->pluck('bal', 'account');
                $pick = fn ($keys) => collect($keys)->sum(fn ($k) => (float) ($sums[$k] ?? 0));
                $bank = $pick(['Bank']); $recv = $pick(['Accounts Receivable']); $vatRec = $pick(['VAT Receivable']);
                $assets = $bank + $recv + $vatRec;
                $pay = -$pick(['Accounts Payable']); $vatPay = -$pick(['VAT Payable']);
                $liab = $pay + $vatPay;
                $equity = $assets - $liab;
                return $base + ['title' => 'Balance Sheet', 'subtitle' => 'Built from the live ledger, so it always balances.', 'sections' => [
                    ['heading' => 'Assets', 'headers' => ['', 'Amount'], 'rows' => [
                        ['Bank', $this->money($bank)], ['Accounts receivable', $this->money($recv)], ['VAT receivable', $this->money($vatRec)],
                        ['Total assets', $this->money($assets), 'b'],
                    ]],
                    ['heading' => 'Liabilities and equity', 'headers' => ['', 'Amount'], 'rows' => [
                        ['Accounts payable', $this->money($pay)], ['VAT payable', $this->money($vatPay)],
                        ['Owner equity and retained earnings (balancing figure)', $this->money($equity)],
                        ['Total liabilities and equity', $this->money($liab + $equity), 'b'],
                    ]],
                ]];
            case 'vat-reconciliation':
                $rows = Tax::where('company_id', $cid)->get()->map(function ($t) use ($cid) {
                    $sNet = Invoice::where('company_id', $cid)->where('tax_id', $t->id)->sum('net');
                    $sVat = Invoice::where('company_id', $cid)->where('tax_id', $t->id)->sum('vat_amount');
                    $pNet = Bill::where('company_id', $cid)->where('tax_id', $t->id)->sum('net');
                    $pVat = Bill::where('company_id', $cid)->where('tax_id', $t->id)->sum('vat_amount');
                    return [$t->name, $this->money($sNet), $this->money($sVat), $this->money($pNet), $this->money($pVat)];
                })->all();
                $out = Invoice::where('company_id', $cid)->sum('vat_amount');
                $in = Bill::where('company_id', $cid)->sum('vat_amount');
                return $base + ['title' => 'VAT Reconciliation', 'subtitle' => 'Output and input tax per tax rate, tied to the return boxes.', 'sections' => [[
                    'headers' => ['Tax', 'Sales net', 'Output VAT', 'Purchases net', 'Input VAT'], 'rows' => $rows,
                    'note' => 'Net VAT position for the period: '.$this->money($out - $in).' (output '.$this->money($out).' less input '.$this->money($in).').',
                ]]];
            case 'receivables-aging':
                $now = Carbon::parse('2026-12-01');
                $rows = Invoice::with('contact')->where('company_id', $cid)->get()->groupBy(fn ($i) => $i->contact->name ?? 'Unknown')
                    ->map(function ($g) use ($now) {
                        $b = [0, 0, 0, 0];
                        foreach ($g as $i) { $days = Carbon::parse($i->date)->diffInDays($now); $b[$days <= 30 ? 0 : ($days <= 60 ? 1 : ($days <= 90 ? 2 : 3))] += (float) $i->gross; }
                        return [$g->first()->contact->name ?? 'Unknown', $this->money($b[0]), $this->money($b[1]), $this->money($b[2]), $this->money($b[3]), $this->money(array_sum($b))];
                    })->values()->all();
                $rows[] = ['Total', '', '', '', '', $this->money(Invoice::where('company_id', $cid)->sum('gross')), 'b'];
                return $base + ['title' => 'Receivables Aging', 'desc' => '', 'subtitle' => 'Open invoice totals by customer and by age of the invoice.', 'sections' => [[
                    'headers' => ['Customer', '0 to 30 days', '31 to 60 days', '61 to 90 days', 'Over 90 days', 'Total'], 'rows' => $rows,
                ]]];
            case 'cash-flow':
                $tx = BankTransaction::where('company_id', $cid)->orderBy('date')->get();
                $in = $tx->where('amount', '>', 0)->sum('amount'); $out = $tx->where('amount', '<', 0)->sum('amount');
                $rows = $tx->map(fn ($t) => [$t->date, $t->description, $t->amount >= 0 ? $this->money($t->amount) : '', $t->amount < 0 ? $this->money(abs($t->amount)) : ''])->all();
                $rows[] = ['Net movement', '', $this->money($in), $this->money(abs($out)), 'b'];
                return $base + ['title' => 'Cash Flow', 'subtitle' => 'Bank movement for the period, in and out.', 'sections' => [[
                    'headers' => ['Date', 'Description', 'Money in', 'Money out'], 'rows' => $rows,
                    'note' => 'Net bank movement: '.$this->money($in + $out).'.',
                ]]];
        }
        abort(404);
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
