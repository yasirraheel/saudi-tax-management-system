<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Bill;
use App\Models\Contact;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Support\CurrentCompany;
use App\Support\Locks;
use App\Support\Poster;
use Illuminate\Http\Request;

class PaymentsController extends Controller
{
    public function received()
    {
        $payments = Payment::with(['contact', 'invoice', 'bankAccount', 'allocations.invoice', 'allocations.bill'])
            ->where('company_id', CurrentCompany::id())->where('type', 'received')
            ->orderByDesc('date')->orderByDesc('id')->get();
        return view('app.payments.received', ['payments' => $payments, 'total' => $payments->sum('amount')]);
    }

    public function made()
    {
        $payments = Payment::with(['contact', 'invoice', 'bankAccount', 'allocations.invoice', 'allocations.bill'])
            ->where('company_id', CurrentCompany::id())->where('type', 'made')
            ->orderByDesc('date')->orderByDesc('id')->get();
        return view('app.payments.made', ['payments' => $payments, 'total' => $payments->sum('amount')]);
    }

    public function create(Request $request)
    {
        $cid = CurrentCompany::id();
        $kind = $request->query('kind') === 'made' ? 'made' : 'received';
        $contactId = $request->query('contact') ? (int) $request->query('contact') : null;
        $prefill = []; // doc id => amount

        if ($request->filled('invoice')) {
            $inv = Invoice::where('company_id', $cid)->where('number', $request->input('invoice'))->first();
            if ($inv) {
                $kind = 'received';
                $contactId = $inv->contact_id;
                $prefill[$inv->id] = $inv->balanceDue();
            }
        }
        if ($request->filled('bill')) {
            $bill = Bill::where('company_id', $cid)->where('number', $request->input('bill'))->first();
            if ($bill) {
                $kind = 'made';
                $contactId = $bill->contact_id;
                $prefill[$bill->id] = $bill->balanceDue();
            }
        }

        $contacts = Contact::where('company_id', $cid)
            ->whereIn('type', $kind === 'received' ? ['Customer', 'Both'] : ['Supplier', 'Both'])
            ->orderBy('name')->get();
        $documents = collect();
        if ($contactId) {
            $documents = $kind === 'received'
                ? Invoice::where('company_id', $cid)->where('contact_id', $contactId)->where('status', '!=', 'Draft')->orderBy('date')->get()->filter(fn ($i) => $i->balanceDue() > 0)->values()
                : Bill::where('company_id', $cid)->where('contact_id', $contactId)->where('status', '!=', 'Draft')->orderBy('date')->get()->filter(fn ($b) => $b->balanceDue() > 0)->values();
        }

        return view('app.payments.create', [
            'kind' => $kind, 'contacts' => $contacts, 'contactId' => $contactId,
            'documents' => $documents, 'prefill' => $prefill,
            'accounts' => BankAccount::where('company_id', $cid)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $cid = CurrentCompany::id();
        $lockModule = $request->input('kind') === 'made' ? 'Purchases' : 'Sales';
        if (Locks::blocked($lockModule, $request->input('date'))) {
            return back()->withInput()->with('error', Locks::message($lockModule));
        }
        $data = $request->validate([
            'kind' => 'required|in:received,made',
            'contact_id' => 'required|integer',
            'amount' => 'required|numeric|min:0.01',
            'bank_charges' => 'nullable|numeric|min:0',
            'date' => 'required|date',
            'mode' => 'required|in:Cash,Bank Transfer,Card,Cheque',
            'bank_account_id' => 'nullable|exists:bank_accounts,id',
            'reference' => 'nullable|string|max:60',
            'notes' => 'nullable|string|max:500',
            'alloc' => 'nullable|array',
            'alloc.*' => 'nullable|numeric|min:0',
        ]);
        $kind = $data['kind'];
        $contact = Contact::where('company_id', $cid)->findOrFail($data['contact_id']);
        $charges = $kind === 'received' ? (float) ($data['bank_charges'] ?? 0) : 0.0;
        if ($charges >= (float) $data['amount']) {
            return back()->withInput()->with('error', 'Bank charges must be less than the amount received.');
        }

        // Resolve and validate the allocations against live balances.
        $allocations = [];
        $usedTotal = 0.0;
        foreach ((array) ($data['alloc'] ?? []) as $docId => $amt) {
            $amt = round((float) $amt, 2);
            if ($amt <= 0) {
                continue;
            }
            $doc = $kind === 'received'
                ? Invoice::where('company_id', $cid)->where('contact_id', $contact->id)->find($docId)
                : Bill::where('company_id', $cid)->where('contact_id', $contact->id)->find($docId);
            if (! $doc) {
                return back()->withInput()->with('error', 'One of the selected documents does not belong to this contact.');
            }
            if ($doc->status === 'Draft') {
                return back()->withInput()->with('error', "Draft document {$doc->number} cannot take payments.");
            }
            if ($amt > $doc->balanceDue()) {
                return back()->withInput()->with('error', "The amount for {$doc->number} is more than its balance due of SAR " . number_format($doc->balanceDue(), 2) . '.');
            }
            $allocations[] = [$doc, $amt];
            $usedTotal += $amt;
        }
        if ($usedTotal > (float) $data['amount'] + 0.001) {
            return back()->withInput()->with('error', 'The amounts applied to documents add up to more than the payment amount.');
        }

        $account = ! empty($data['bank_account_id']) ? BankAccount::where('company_id', $cid)->find($data['bank_account_id']) : null;
        $firstDoc = $allocations[0][0] ?? null;
        $payment = Payment::create([
            'company_id' => $cid,
            'number' => $this->nextPaymentNumber($cid),
            'type' => $kind,
            'contact_id' => $contact->id,
            'invoice_id' => $kind === 'received' ? $firstDoc?->id : null,
            'bill_id' => $kind === 'made' ? $firstDoc?->id : null,
            'date' => $data['date'], 'amount' => $data['amount'], 'bank_charges' => $charges,
            'mode' => $data['mode'], 'bank_account_id' => $account?->id,
            'reference' => $data['reference'] ?? null, 'notes' => $data['notes'] ?? null,
        ]);
        foreach ($allocations as [$doc, $amt]) {
            PaymentAllocation::create([
                'company_id' => $cid, 'payment_id' => $payment->id,
                'invoice_id' => $kind === 'received' ? $doc->id : null,
                'bill_id' => $kind === 'made' ? $doc->id : null,
                'amount' => $amt,
            ]);
            $doc->increment('amount_paid', $amt);
            $doc->refresh();
            $doc->refreshStatus();
        }
        if ($account) {
            $net = $payment->netCash();
            $account->increment('balance', $kind === 'received' ? $net : -$net);
            BankTransaction::create([
                'bank_account_id' => $account->id, 'date' => $data['date'],
                'description' => ($kind === 'received' ? 'Payment received' : 'Payment made') . ' · ' . ($contact->display_name ?: $contact->name) . ($allocations ? ' · ' . implode(', ', array_map(fn ($a) => $a[0]->number, array_slice($allocations, 0, 3))) : ''),
                'amount' => $kind === 'received' ? $net : -$net,
                'category' => $kind === 'received' ? 'Customer Payment' : 'Supplier Payment',
                'source' => 'payment', 'counted' => true,
                'matched_ref' => $firstDoc?->number, 'payment_id' => $payment->id,
            ]);
        }
        Poster::payment($payment);
        if ($kind === 'received') {
            \App\Support\Notifier::paymentReceived($payment);
        }
        $unused = round((float) $data['amount'] - $usedTotal, 2);
        $msg = 'Payment of SAR ' . number_format((float) $data['amount'], 2) . ' recorded for ' . ($contact->display_name ?: $contact->name) . '.';
        if ($unused > 0) {
            $msg .= ' SAR ' . number_format($unused, 2) . ' is unused and stays as credit for this ' . ($kind === 'received' ? 'customer' : 'vendor') . '.';
        }
        return redirect()->route($kind === 'received' ? 'app.payments.received' : 'app.payments.made')->with('success', $msg);
    }

    private function nextPaymentNumber(int $cid): string
    {
        $max = 0;
        foreach (Payment::where('company_id', $cid)->pluck('number') as $number) {
            if (preg_match('/(\d+)$/', (string) $number, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
        return (string) ($max + 1);
    }

    /** Apply part of an existing payment's unused amount to one document. */
    public function applyUnused(Request $request, int $id)
    {
        $cid = CurrentCompany::id();
        $payment = Payment::where('company_id', $cid)->findOrFail($id);
        $data = $request->validate([
            'document' => 'required|string',
            'amount' => 'required|numeric|min:0.01',
        ]);
        [$kind, $docId] = explode(':', $data['document']);
        $doc = $kind === 'invoice'
            ? Invoice::where('company_id', $cid)->findOrFail($docId)
            : Bill::where('company_id', $cid)->findOrFail($docId);
        if ((int) $doc->contact_id !== (int) $payment->contact_id) {
            return back()->with('error', 'That document belongs to a different contact.');
        }
        if ((float) $data['amount'] > $payment->unused()) {
            return back()->with('error', 'Only SAR ' . number_format($payment->unused(), 2) . ' of this payment is unused.');
        }
        if ((float) $data['amount'] > $doc->balanceDue()) {
            return back()->with('error', 'The amount is more than the balance due of ' . $doc->number . '.');
        }
        PaymentAllocation::create([
            'company_id' => $cid, 'payment_id' => $payment->id,
            'invoice_id' => $kind === 'invoice' ? $doc->id : null,
            'bill_id' => $kind === 'bill' ? $doc->id : null,
            'amount' => $data['amount'],
        ]);
        $doc->increment('amount_paid', $data['amount']);
        $doc->refresh();
        $doc->refreshStatus();
        return back()->with('success', 'SAR ' . number_format((float) $data['amount'], 2) . ' of the unused payment was applied to ' . $doc->number . '.');
    }

    public function destroy(int $id)
    {
        $payment = Payment::where('company_id', CurrentCompany::id())->findOrFail($id);
        $lockModule = $payment->type === 'made' ? 'Purchases' : 'Sales';
        if (Locks::blocked($lockModule, $payment->date)) {
            return back()->with('error', Locks::message($lockModule));
        }
        $touched = [];
        foreach ($payment->allocations as $alloc) {
            $doc = $alloc->invoice ?? $alloc->bill;
            if ($doc) {
                $doc->decrement('amount_paid', $alloc->amount);
                $touched[] = $doc;
            }
        }
        // Legacy payments without allocation rows fall back to their document.
        if ($payment->allocations->isEmpty() && ($legacy = $payment->invoice ?? $payment->bill)) {
            $legacy->decrement('amount_paid', $payment->amount);
            $touched[] = $legacy;
        }
        if ($payment->bankAccount) {
            $net = $payment->netCash();
            $payment->bankAccount->increment('balance', $payment->type === 'received' ? -$net : $net);
            BankTransaction::where('payment_id', $payment->id)->delete();
        }
        Poster::unpost('payment', $payment->id);
        $payment->allocations()->delete();
        $payment->delete();
        foreach ($touched as $doc) {
            $doc->refresh();
            $doc->refreshStatus();
        }
        return back()->with('success', 'Payment deleted. Balances and statuses were recalculated.');
    }
}
