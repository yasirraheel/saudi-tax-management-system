<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\BankTransaction;
use App\Models\Bill;
use App\Models\Contact;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\VatReturn;
use App\Support\CurrentCompany;

class DashboardController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $cid = CurrentCompany::id();

        // Period switcher: the pill on the dashboard really filters.
        $period = in_array($request->input('period'), ['month', 'quarter', 'year', 'all'], true) ? $request->input('period') : 'quarter';
        $now = now();
        [$rangeStart, $rangeEnd, $periodLabel] = match ($period) {
            'month' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth(), 'This month'],
            'year' => [$now->copy()->startOfYear(), $now->copy()->endOfYear(), 'This year'],
            'all' => [null, null, 'All time'],
            default => [$now->copy()->startOfQuarter(), $now->copy()->endOfQuarter(), 'This quarter'],
        };
        $inRange = function ($q) use ($rangeStart, $rangeEnd) {
            if ($rangeStart) {
                $q->whereDate('date', '>=', $rangeStart->toDateString())->whereDate('date', '<=', $rangeEnd->toDateString());
            }
            return $q;
        };

        $queue = collect();
        foreach (Invoice::with('contact')->where('company_id', $cid)->whereIn('status', ['Draft'])->get() as $i) {
            $queue->push(['doc' => $i->number, 'party' => $i->contact->name ?? '', 'amount' => $i->gross, 'status' => $i->status, 'url' => route('app.sales.show', $i->number)]);
        }
        foreach (Bill::with('contact')->where('company_id', $cid)->whereIn('status', ['Draft'])->get() as $b) {
            $queue->push(['doc' => $b->number, 'party' => $b->contact->name ?? '', 'amount' => $b->gross, 'status' => $b->status, 'url' => route('app.purchases.show', $b->number)]);
        }
        foreach (Expense::where('company_id', $cid)->where('status', 'VAT check')->get() as $e) {
            $queue->push(['doc' => $e->number, 'party' => $e->paid_to, 'amount' => $e->gross, 'status' => $e->status, 'url' => route('app.expenses.edit', $e->number)]);
        }

        $vat = VatReturn::where('company_id', $cid)->latest('id')->first();
        $accountIds = \App\Models\BankAccount::where('company_id', $cid)->pluck('id');
        $cashIn = BankTransaction::whereIn('bank_account_id', $accountIds)->where('counted', true)->where('amount', '>', 0)->tap($inRange)->sum('amount');
        $receivables = Invoice::where('company_id', $cid)->sum('gross');
        $payables = Bill::where('company_id', $cid)->sum('gross');

        $aging = Contact::where('company_id', $cid)->where('type', 'Customer')->get()->map(function ($c) use ($cid) {
            $total = Invoice::where('company_id', $cid)->where('contact_id', $c->id)->sum('gross');
            return ['name' => $c->name, 'total' => $total];
        })->filter(fn ($r) => $r['total'] > 0)->values();

        return view('app.dashboard', [
            'queue' => $queue,
            'vat' => $vat,
            'cashIn' => $cashIn,
            'receivables' => $receivables,
            'payables' => $payables,
            'aging' => $aging,
            'pendingCount' => $queue->count(),
            'unreconciled' => BankTransaction::whereIn('bank_account_id', $accountIds)->whereNull('matched_ref')->count(),
            'revenue' => Invoice::where('company_id', $cid)->tap($inRange)->sum('net'),
            'invoiceCount' => Invoice::where('company_id', $cid)->tap($inRange)->count(),
            'period' => $period,
            'periodLabel' => $periodLabel,
            'flowMonths' => $this->flowMonths($accountIds, $rangeStart, $rangeEnd),
            'company' => CurrentCompany::get(),
            'ownerName' => optional(\App\Models\User::where('company_id', $cid)->where('role', 'Owner')->first())->name,
        ]);
    }

    /** Real monthly cash movement (counted lines) for the chart. */
    private function flowMonths($accountIds, $rangeStart, $rangeEnd): array
    {
        $tx = BankTransaction::whereIn('bank_account_id', $accountIds)->where('counted', true)
            ->when($rangeStart, fn ($q) => $q->whereDate('date', '>=', $rangeStart->toDateString())->whereDate('date', '<=', $rangeEnd->toDateString()))
            ->orderBy('date')->get();
        $months = [];
        foreach ($tx as $t) {
            $key = $t->date->format('Y-m');
            $months[$key] ??= ['label' => $t->date->format('M'), 'in' => 0.0, 'out' => 0.0];
            if ($t->amount >= 0) {
                $months[$key]['in'] += (float) $t->amount;
            } else {
                $months[$key]['out'] += abs((float) $t->amount);
            }
        }
        $months = array_slice(array_values($months), -6);
        $max = max(1.0, collect($months)->max(fn ($m) => max($m['in'], $m['out'])));
        foreach ($months as &$m) {
            $m['inPct'] = round($m['in'] / $max * 100);
            $m['outPct'] = round($m['out'] / $max * 100);
        }
        return $months;
    }
}
