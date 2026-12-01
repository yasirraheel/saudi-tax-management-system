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
    public function index()
    {
        $cid = CurrentCompany::id();

        $queue = collect();
        foreach (Invoice::with('contact')->where('company_id', $cid)->whereIn('status', ['Draft', 'Ready to post'])->get() as $i) {
            $queue->push(['doc' => $i->number, 'party' => $i->contact->name ?? '', 'amount' => $i->gross, 'status' => $i->status]);
        }
        foreach (Bill::with('contact')->where('company_id', $cid)->whereIn('status', ['Draft', 'Ready to post'])->get() as $b) {
            $queue->push(['doc' => $b->number, 'party' => $b->contact->name ?? '', 'amount' => $b->gross, 'status' => $b->status]);
        }
        foreach (Expense::where('company_id', $cid)->where('status', 'VAT check')->get() as $e) {
            $queue->push(['doc' => $e->number, 'party' => $e->paid_to, 'amount' => $e->gross, 'status' => $e->status]);
        }

        $vat = VatReturn::where('company_id', $cid)->latest('id')->first();
        $accountIds = \App\Models\BankAccount::where('company_id', $cid)->pluck('id');
        $cashIn = BankTransaction::whereIn('bank_account_id', $accountIds)->where('amount', '>', 0)->sum('amount');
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
            'latest' => Invoice::where('company_id', $cid)->orderByDesc('date')->orderByDesc('number')->first(),
            'revenue' => Invoice::where('company_id', $cid)->sum('net'),
            'invoiceCount' => Invoice::where('company_id', $cid)->count(),
            'company' => CurrentCompany::get(),
            'ownerName' => optional(\App\Models\User::where('company_id', $cid)->where('role', 'Owner')->first())->name,
        ]);
    }
}
