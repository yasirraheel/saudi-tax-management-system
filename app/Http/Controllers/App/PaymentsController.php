<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Bill;
use App\Models\Invoice;
use App\Models\Payment;
use App\Support\CurrentCompany;
use App\Support\Poster;
use Illuminate\Http\Request;

class PaymentsController extends Controller
{
    public function received()
    {
        $payments = Payment::with(['contact', 'invoice', 'bankAccount'])
            ->where('company_id', CurrentCompany::id())->where('type', 'received')
            ->orderByDesc('date')->orderByDesc('id')->get();
        return view('app.payments.received', ['payments' => $payments, 'total' => $payments->sum('amount')]);
    }

    public function made()
    {
        $payments = Payment::with(['contact', 'bill', 'bankAccount'])
            ->where('company_id', CurrentCompany::id())->where('type', 'made')
            ->orderByDesc('date')->orderByDesc('id')->get();
        return view('app.payments.made', ['payments' => $payments, 'total' => $payments->sum('amount')]);
    }

    public function create(Request $request)
    {
        $cid = CurrentCompany::id();
        $selected = null;
        if ($request->filled('invoice')) {
            $inv = Invoice::where('company_id', $cid)->where('number', $request->input('invoice'))->first();
            if ($inv) {
                $selected = 'invoice:'.$inv->id;
            }
        }
        if ($request->filled('bill')) {
            $bill = Bill::where('company_id', $cid)->where('number', $request->input('bill'))->first();
            if ($bill) {
                $selected = 'bill:'.$bill->id;
            }
        }
        $invoices = Invoice::with('contact')->where('company_id', $cid)->where('status', '!=', 'Draft')->get()
            ->filter(fn ($i) => $i->balanceDue() > 0)->values();
        $bills = Bill::with('contact')->where('company_id', $cid)->where('status', '!=', 'Draft')->get()
            ->filter(fn ($b) => $b->balanceDue() > 0)->values();
        return view('app.payments.create', [
            'invoices' => $invoices, 'bills' => $bills, 'selected' => $selected,
            'accounts' => BankAccount::where('company_id', $cid)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $cid = CurrentCompany::id();
        $data = $request->validate([
            'document' => 'required|string',
            'amount' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'mode' => 'required|in:Cash,Bank Transfer,Card,Cheque',
            'bank_account_id' => 'nullable|exists:bank_accounts,id',
            'reference' => 'nullable|string|max:60',
            'notes' => 'nullable|string|max:500',
        ]);
        [$kind, $id] = explode(':', $data['document']);
        $doc = $kind === 'invoice'
            ? Invoice::where('company_id', $cid)->findOrFail($id)
            : Bill::where('company_id', $cid)->findOrFail($id);
        if ($doc->status === 'Draft') {
            return back()->withInput()->with('error', 'Draft documents cannot take payments. Mark the document as sent or open first.');
        }
        if ((float) $data['amount'] > $doc->balanceDue()) {
            return back()->withInput()->with('error', 'The amount is more than the balance due of SAR '.number_format($doc->balanceDue(), 2).'.');
        }
        $account = ! empty($data['bank_account_id']) ? BankAccount::where('company_id', $cid)->find($data['bank_account_id']) : null;
        $payment = Payment::create([
            'company_id' => $cid,
            'type' => $kind === 'invoice' ? 'received' : 'made',
            'contact_id' => $doc->contact_id,
            'invoice_id' => $kind === 'invoice' ? $doc->id : null,
            'bill_id' => $kind === 'bill' ? $doc->id : null,
            'date' => $data['date'], 'amount' => $data['amount'], 'mode' => $data['mode'],
            'bank_account_id' => $account?->id, 'reference' => $data['reference'] ?? null, 'notes' => $data['notes'] ?? null,
        ]);
        $doc->increment('amount_paid', $data['amount']);
        if ($account) {
            $account->increment('balance', $payment->type === 'received' ? $data['amount'] : -$data['amount']);
            // The payment also lands in the account as an already matched
            // line, so the book balance always equals opening + counted
            // lines, and a statement import can match against it later.
            BankTransaction::create([
                'bank_account_id' => $account->id, 'date' => $data['date'],
                'description' => ($payment->type === 'received' ? 'Payment received' : 'Payment made').' · '.$doc->number.' · '.($doc->contact->name ?? ''),
                'amount' => $payment->type === 'received' ? $data['amount'] : -$data['amount'],
                'category' => $payment->type === 'received' ? 'Customer Payment' : 'Supplier Payment',
                'source' => 'payment', 'counted' => true,
                'matched_ref' => $doc->number, 'payment_id' => $payment->id,
            ]);
        }
        $doc->refresh();
        $doc->refreshStatus();
        Poster::payment($payment);
        \App\Support\Notifier::paymentReceived($payment);
        $route = $kind === 'invoice' ? route('app.sales.show', $doc->number) : route('app.purchases.show', $doc->number);
        return redirect($route)->with('success', 'Payment of SAR '.number_format($data['amount'], 2)." recorded for {$doc->number}.");
    }

    public function destroy(int $id)
    {
        $payment = Payment::where('company_id', CurrentCompany::id())->findOrFail($id);
        $doc = $payment->invoice ?? $payment->bill;
        if ($doc) {
            $doc->decrement('amount_paid', $payment->amount);
        }
        if ($payment->bankAccount) {
            $payment->bankAccount->increment('balance', $payment->type === 'received' ? -$payment->amount : $payment->amount);
            BankTransaction::where('payment_id', $payment->id)->delete();
        }
        Poster::unpost('payment', $payment->id);
        $payment->delete();
        if ($doc) {
            $doc->refresh();
            $doc->refreshStatus();
            $route = $payment->type === 'received' ? route('app.sales.show', $doc->number) : route('app.purchases.show', $doc->number);
            return redirect($route)->with('success', 'Payment deleted. The balance and status were recalculated.');
        }
        return back()->with('success', 'Payment deleted.');
    }
}
