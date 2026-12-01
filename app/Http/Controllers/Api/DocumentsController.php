<?php

namespace App\Http\Controllers\Api;

use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Bill;
use App\Models\CreditApplication;
use App\Models\CreditNote;
use App\Models\DeliveryChallan;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Quote;
use App\Models\VendorCredit;
use App\Models\VendorCreditApplication;
use App\Support\DocumentCalculator;
use App\Support\Fatoora\FatooraService;
use App\Support\Poster;
use Illuminate\Http\Request;

/**
 * The document engine over JSON: invoices, bills, credit notes, vendor credits,
 * quotes, delivery challans and payments. Same rules as the web controllers,
 * including the Fatoora guards on issued documents.
 */
class DocumentsController extends ApiController
{
    private function find(string $model, Request $request, string $number)
    {
        return $model::with(['contact', 'lines.tax', 'lines.item'])
            ->where('company_id', $this->cid($request))->where('number', $number)->firstOrFail();
    }

    private function listDocs(string $model, Request $request)
    {
        $docs = $model::with('contact')->where('company_id', $this->cid($request))
            ->orderByDesc('date')->orderByDesc('id')->get();
        return response()->json(['data' => $docs->map(fn ($d) => $this->docArray($d))->all()]);
    }

    // ---- Invoices -------------------------------------------------------

    public function invoices(Request $request) { return $this->listDocs(Invoice::class, $request); }

    public function invoice(Request $request, string $number)
    {
        $invoice = $this->find(Invoice::class, $request, $number);
        FatooraService::finalizeInvoice($invoice);
        $invoice->refresh();
        $out = $this->docArray($invoice, true);
        $out['payments'] = $invoice->payments->map(fn ($p) => [
            'id' => $p->id, 'date' => $p->date?->format('Y-m-d'), 'amount' => (float) $p->amount,
            'mode' => $p->mode, 'reference' => $p->reference,
        ])->all();
        return response()->json(['data' => $out]);
    }

    public function storeInvoice(Request $request)
    {
        $cid = $this->cid($request);
        $rows = $this->lineRows($request);
        if ($rows === null) {
            return response()->json(['message' => 'Add at least one line with a description or an item.'], 422);
        }
        $data = $request->validate([
            'contact_id' => 'required|exists:contacts,id', 'date' => 'required|date', 'due_date' => 'nullable|date',
            'tax_mode' => 'required|in:exclusive,inclusive', 'invoice_kind' => 'nullable|in:auto,standard,simplified',
            'transaction_type' => 'nullable|in:standard,nominal,export,summary', 'notes' => 'nullable|string|max:1000',
        ]);
        $totals = DocumentCalculator::compute($rows, $data['tax_mode'], $cid);
        $number = DocumentCalculator::nextNumber(Invoice::class, 'INV', $cid);
        $invoice = Invoice::create([
            'company_id' => $cid, 'contact_id' => $data['contact_id'], 'number' => $number,
            'date' => $data['date'], 'due_date' => $data['due_date'] ?? $data['date'],
            'tax_mode' => $data['tax_mode'], 'notes' => $data['notes'] ?? null,
            'invoice_kind' => $data['invoice_kind'] ?? 'auto', 'transaction_type' => $data['transaction_type'] ?? 'standard',
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => $this->headerTaxId($totals), 'vat_rate' => $this->headerTaxRate($totals),
            'status' => $request->input('action') === 'send' ? 'Sent' : 'Draft',
        ]);
        $invoice->lines()->createMany($totals['lines']);
        Poster::invoice($invoice);
        FatooraService::finalizeInvoice($invoice);
        return response()->json(['data' => $this->docArray($invoice->fresh(), true)], 201);
    }

    public function updateInvoice(Request $request, string $number)
    {
        $cid = $this->cid($request);
        $invoice = Invoice::where('company_id', $cid)->where('number', $number)->firstOrFail();
        if ($invoice->fatoora_uuid) {
            return response()->json(['message' => 'This invoice is already issued for Fatoora, so it cannot be edited. Issue a credit note instead.'], 422);
        }
        if ((float) $invoice->amount_paid > 0 || (float) $invoice->credit_applied > 0) {
            return response()->json(['message' => 'This invoice has payments or credits applied, so it cannot be edited.'], 422);
        }
        $rows = $this->lineRows($request);
        if ($rows === null) {
            return response()->json(['message' => 'Add at least one line with a description or an item.'], 422);
        }
        $data = $request->validate([
            'contact_id' => 'required|exists:contacts,id', 'date' => 'required|date', 'due_date' => 'nullable|date',
            'tax_mode' => 'required|in:exclusive,inclusive', 'invoice_kind' => 'nullable|in:auto,standard,simplified',
            'transaction_type' => 'nullable|in:standard,nominal,export,summary', 'notes' => 'nullable|string|max:1000',
        ]);
        $totals = DocumentCalculator::compute($rows, $data['tax_mode'], $cid);
        $invoice->update([
            'contact_id' => $data['contact_id'], 'date' => $data['date'], 'due_date' => $data['due_date'] ?? $data['date'],
            'tax_mode' => $data['tax_mode'], 'notes' => $data['notes'] ?? null,
            'invoice_kind' => $data['invoice_kind'] ?? 'auto', 'transaction_type' => $data['transaction_type'] ?? 'standard',
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => $this->headerTaxId($totals), 'vat_rate' => $this->headerTaxRate($totals),
        ]);
        $invoice->lines()->delete();
        $invoice->lines()->createMany($totals['lines']);
        $invoice->refreshStatus();
        Poster::invoice($invoice->fresh());
        return response()->json(['data' => $this->docArray($invoice->fresh(), true)]);
    }

    public function markInvoiceSent(Request $request, string $number)
    {
        $invoice = Invoice::where('company_id', $this->cid($request))->where('number', $number)->firstOrFail();
        if ($invoice->status === 'Draft') {
            $invoice->update(['status' => 'Sent']);
            Poster::invoice($invoice->fresh());
            FatooraService::finalizeInvoice($invoice->fresh());
        }
        return response()->json(['data' => $this->docArray($invoice->fresh(), true)]);
    }

    /** Email the invoice PDF to the customer on the contact record. */
    public function emailInvoice(Request $request, string $number)
    {
        $invoice = Invoice::where('company_id', $this->cid($request))->where('number', $number)->firstOrFail();
        [$ok, $message] = \App\Support\Notifier::invoice($invoice, $request->input('email') ?: null);
        return response()->json(['message' => $message], $ok ? 200 : 422);
    }

    public function destroyInvoice(Request $request, string $number)
    {
        $invoice = Invoice::where('company_id', $this->cid($request))->where('number', $number)->firstOrFail();
        if ($invoice->fatoora_uuid) {
            return response()->json(['message' => 'This invoice is already issued for Fatoora, so it cannot be deleted. Issue a credit note instead.'], 422);
        }
        Poster::unpost('invoice', $invoice->id);
        $invoice->delete();
        return response()->json(['message' => "Invoice {$number} deleted."]);
    }

    // ---- Bills ----------------------------------------------------------

    public function bills(Request $request) { return $this->listDocs(Bill::class, $request); }

    public function bill(Request $request, string $number)
    {
        return response()->json(['data' => $this->docArray($this->find(Bill::class, $request, $number), true)]);
    }

    private function billTotals(array $rows, array $data, int $cid): array
    {
        $totals = DocumentCalculator::compute($rows, $data['tax_mode'], $cid);
        if (($data['discount_level'] ?? 'line') === 'transaction' && (float) ($data['discount_pct'] ?? 0) > 0) {
            $totals = array_merge($totals, DocumentCalculator::applyTransactionDiscount($totals, (float) $data['discount_pct'], ! empty($data['discount_after_tax'])));
        } else {
            $totals['discount_amount'] = 0.0;
        }
        return $totals;
    }

    private function billData(Request $request): array
    {
        return $request->validate([
            'contact_id' => 'required|exists:contacts,id', 'date' => 'required|date', 'due_date' => 'nullable|date',
            'tax_mode' => 'required|in:exclusive,inclusive', 'discount_level' => 'nullable|in:line,transaction',
            'discount_pct' => 'nullable|numeric|min:0|max:100', 'discount_after_tax' => 'nullable|boolean',
            'notes' => 'nullable|string|max:1000',
        ]);
    }

    public function storeBill(Request $request)
    {
        $cid = $this->cid($request);
        $rows = $this->lineRows($request);
        if ($rows === null) {
            return response()->json(['message' => 'Add at least one line with a description or an item.'], 422);
        }
        $data = $this->billData($request);
        $data['discount_level'] = $data['discount_level'] ?? 'line';
        $totals = $this->billTotals($rows, $data, $cid);
        $number = DocumentCalculator::nextNumber(Bill::class, 'BILL', $cid);
        $bill = Bill::create([
            'company_id' => $cid, 'contact_id' => $data['contact_id'], 'number' => $number,
            'date' => $data['date'], 'due_date' => $data['due_date'] ?? $data['date'],
            'tax_mode' => $data['tax_mode'], 'notes' => $data['notes'] ?? null,
            'discount_level' => $data['discount_level'], 'discount_pct' => $data['discount_pct'] ?? 0,
            'discount_amount' => $totals['discount_amount'], 'discount_after_tax' => ! empty($data['discount_after_tax']),
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => $this->headerTaxId($totals), 'vat_rate' => $this->headerTaxRate($totals),
            'status' => $request->input('action') === 'open' ? 'Open' : 'Draft',
        ]);
        $bill->lines()->createMany($totals['lines']);
        Poster::bill($bill);
        return response()->json(['data' => $this->docArray($bill->fresh(), true)], 201);
    }

    public function updateBill(Request $request, string $number)
    {
        $cid = $this->cid($request);
        $bill = Bill::where('company_id', $cid)->where('number', $number)->firstOrFail();
        if ((float) $bill->amount_paid > 0 || (float) $bill->credit_applied > 0) {
            return response()->json(['message' => 'This bill has payments or credits applied, so it cannot be edited.'], 422);
        }
        $rows = $this->lineRows($request);
        if ($rows === null) {
            return response()->json(['message' => 'Add at least one line with a description or an item.'], 422);
        }
        $data = $this->billData($request);
        $data['discount_level'] = $data['discount_level'] ?? 'line';
        $totals = $this->billTotals($rows, $data, $cid);
        $bill->update([
            'contact_id' => $data['contact_id'], 'date' => $data['date'], 'due_date' => $data['due_date'] ?? $data['date'],
            'tax_mode' => $data['tax_mode'], 'notes' => $data['notes'] ?? null,
            'discount_level' => $data['discount_level'], 'discount_pct' => $data['discount_pct'] ?? 0,
            'discount_amount' => $totals['discount_amount'], 'discount_after_tax' => ! empty($data['discount_after_tax']),
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => $this->headerTaxId($totals), 'vat_rate' => $this->headerTaxRate($totals),
        ]);
        $bill->lines()->delete();
        $bill->lines()->createMany($totals['lines']);
        $bill->refreshStatus();
        Poster::bill($bill->fresh());
        return response()->json(['data' => $this->docArray($bill->fresh(), true)]);
    }

    public function markBillOpen(Request $request, string $number)
    {
        $bill = Bill::where('company_id', $this->cid($request))->where('number', $number)->firstOrFail();
        if ($bill->status === 'Draft') {
            $bill->update(['status' => 'Open']);
            Poster::bill($bill->fresh());
        }
        return response()->json(['data' => $this->docArray($bill->fresh(), true)]);
    }

    public function destroyBill(Request $request, string $number)
    {
        $bill = Bill::where('company_id', $this->cid($request))->where('number', $number)->firstOrFail();
        Poster::unpost('bill', $bill->id);
        $bill->delete();
        return response()->json(['message' => "Bill {$number} deleted."]);
    }

    // ---- Credit notes & vendor credits -----------------------------------

    public function creditNotes(Request $request) { return $this->listDocs(CreditNote::class, $request); }

    public function creditNote(Request $request, string $number)
    {
        $note = $this->find(CreditNote::class, $request, $number);
        FatooraService::finalizeCreditNote($note);
        return response()->json(['data' => $this->docArray($note->fresh(), true)]);
    }

    public function storeCreditNote(Request $request)
    {
        $cid = $this->cid($request);
        $rows = $this->lineRows($request);
        if ($rows === null) {
            return response()->json(['message' => 'Add at least one line with a description or an item.'], 422);
        }
        $data = $request->validate([
            'contact_id' => 'required|exists:contacts,id', 'invoice_id' => 'nullable|exists:invoices,id',
            'date' => 'required|date', 'reason' => 'nullable|string|max:120',
            'transaction_type' => 'nullable|in:standard,nominal,export,summary',
            'tax_mode' => 'required|in:exclusive,inclusive', 'notes' => 'nullable|string|max:1000',
        ]);
        $totals = DocumentCalculator::compute($rows, $data['tax_mode'], $cid);
        $number = DocumentCalculator::nextNumber(CreditNote::class, 'CN', $cid);
        $note = CreditNote::create([
            'company_id' => $cid, 'contact_id' => $data['contact_id'], 'invoice_id' => $data['invoice_id'] ?? null,
            'number' => $number, 'date' => $data['date'], 'reason' => $data['reason'] ?? null, 'notes' => $data['notes'] ?? null,
            'transaction_type' => $data['transaction_type'] ?? 'standard',
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'], 'status' => 'Open',
        ]);
        $note->lines()->createMany($totals['lines']);
        if (! empty($data['invoice_id'])) {
            $invoice = Invoice::where('company_id', $cid)->find($data['invoice_id']);
            if ($invoice && (int) $invoice->contact_id === (int) $data['contact_id']) {
                $amount = min($invoice->balanceDue(), $note->balance());
                if ($amount > 0) {
                    CreditApplication::create(['credit_note_id' => $note->id, 'invoice_id' => $invoice->id, 'amount' => $amount]);
                    $invoice->increment('credit_applied', $amount);
                    $note->increment('applied_amount', $amount);
                    $invoice->refreshStatus();
                }
            }
        }
        Poster::creditNote($note);
        FatooraService::finalizeCreditNote($note);
        return response()->json(['data' => $this->docArray($note->fresh(), true)], 201);
    }

    public function applyCreditNote(Request $request, string $number)
    {
        $cid = $this->cid($request);
        $note = CreditNote::where('company_id', $cid)->where('number', $number)->firstOrFail();
        $data = $request->validate(['invoice_id' => 'required|exists:invoices,id', 'amount' => 'required|numeric|min:0.01']);
        $invoice = Invoice::where('company_id', $cid)->where('contact_id', $note->contact_id)->findOrFail($data['invoice_id']);
        $max = min($note->balance(), $invoice->balanceDue());
        if ((float) $data['amount'] > $max) {
            return response()->json(['message' => 'You can apply at most SAR '.number_format($max, 2).' here.'], 422);
        }
        CreditApplication::create(['credit_note_id' => $note->id, 'invoice_id' => $invoice->id, 'amount' => $data['amount']]);
        $invoice->increment('credit_applied', $data['amount']);
        $note->increment('applied_amount', $data['amount']);
        $invoice->refreshStatus();
        Poster::creditNote($note->fresh());
        return response()->json(['data' => $this->docArray($note->fresh(), true)]);
    }

    public function destroyCreditNote(Request $request, string $number)
    {
        $note = CreditNote::with('applications.invoice')->where('company_id', $this->cid($request))->where('number', $number)->firstOrFail();
        if ($note->fatoora_uuid) {
            return response()->json(['message' => 'This credit note is already issued for Fatoora, so it cannot be deleted.'], 422);
        }
        Poster::unpost('credit_note', $note->id);
        foreach ($note->applications as $app) {
            $app->invoice->decrement('credit_applied', $app->amount);
            $app->invoice->refreshStatus();
        }
        $note->delete();
        return response()->json(['message' => "Credit note {$number} deleted."]);
    }

    public function vendorCredits(Request $request) { return $this->listDocs(VendorCredit::class, $request); }

    public function vendorCredit(Request $request, string $number)
    {
        return response()->json(['data' => $this->docArray($this->find(VendorCredit::class, $request, $number), true)]);
    }

    public function storeVendorCredit(Request $request)
    {
        $cid = $this->cid($request);
        $rows = $this->lineRows($request);
        if ($rows === null) {
            return response()->json(['message' => 'Add at least one line with a description or an item.'], 422);
        }
        $data = $request->validate([
            'contact_id' => 'required|exists:contacts,id', 'bill_id' => 'nullable|exists:bills,id',
            'date' => 'required|date', 'reason' => 'nullable|string|max:120',
            'tax_mode' => 'required|in:exclusive,inclusive', 'notes' => 'nullable|string|max:1000',
        ]);
        $totals = DocumentCalculator::compute($rows, $data['tax_mode'], $cid);
        $number = DocumentCalculator::nextNumber(VendorCredit::class, 'VC', $cid);
        $credit = VendorCredit::create([
            'company_id' => $cid, 'contact_id' => $data['contact_id'], 'bill_id' => $data['bill_id'] ?? null,
            'number' => $number, 'date' => $data['date'], 'reason' => $data['reason'] ?? null, 'notes' => $data['notes'] ?? null,
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'], 'status' => 'Open',
        ]);
        $credit->lines()->createMany($totals['lines']);
        if (! empty($data['bill_id'])) {
            $bill = Bill::where('company_id', $cid)->find($data['bill_id']);
            if ($bill && (int) $bill->contact_id === (int) $data['contact_id']) {
                $amount = min($bill->balanceDue(), $credit->balance());
                if ($amount > 0) {
                    VendorCreditApplication::create(['vendor_credit_id' => $credit->id, 'bill_id' => $bill->id, 'amount' => $amount]);
                    $bill->increment('credit_applied', $amount);
                    $credit->increment('applied_amount', $amount);
                    $bill->refreshStatus();
                }
            }
        }
        Poster::vendorCredit($credit);
        return response()->json(['data' => $this->docArray($credit->fresh(), true)], 201);
    }

    public function applyVendorCredit(Request $request, string $number)
    {
        $cid = $this->cid($request);
        $credit = VendorCredit::where('company_id', $cid)->where('number', $number)->firstOrFail();
        $data = $request->validate(['bill_id' => 'required|exists:bills,id', 'amount' => 'required|numeric|min:0.01']);
        $bill = Bill::where('company_id', $cid)->where('contact_id', $credit->contact_id)->findOrFail($data['bill_id']);
        $max = min($credit->balance(), $bill->balanceDue());
        if ((float) $data['amount'] > $max) {
            return response()->json(['message' => 'You can apply at most SAR '.number_format($max, 2).' here.'], 422);
        }
        VendorCreditApplication::create(['vendor_credit_id' => $credit->id, 'bill_id' => $bill->id, 'amount' => $data['amount']]);
        $bill->increment('credit_applied', $data['amount']);
        $credit->increment('applied_amount', $data['amount']);
        $bill->refreshStatus();
        Poster::vendorCredit($credit->fresh());
        return response()->json(['data' => $this->docArray($credit->fresh(), true)]);
    }

    public function destroyVendorCredit(Request $request, string $number)
    {
        $credit = VendorCredit::with('applications.bill')->where('company_id', $this->cid($request))->where('number', $number)->firstOrFail();
        Poster::unpost('vendor_credit', $credit->id);
        foreach ($credit->applications as $app) {
            $app->bill->decrement('credit_applied', $app->amount);
            $app->bill->refreshStatus();
        }
        $credit->delete();
        return response()->json(['message' => "Vendor credit {$number} deleted."]);
    }

    // ---- Quotes & challans ------------------------------------------------

    public function quotes(Request $request) { return $this->listDocs(Quote::class, $request); }
    public function quote(Request $request, string $number) { return response()->json(['data' => $this->docArray($this->find(Quote::class, $request, $number), true)]); }

    public function storeQuote(Request $request)
    {
        $cid = $this->cid($request);
        $rows = $this->lineRows($request);
        if ($rows === null) {
            return response()->json(['message' => 'Add at least one line with a description or an item.'], 422);
        }
        $data = $request->validate([
            'contact_id' => 'required|exists:contacts,id', 'date' => 'required|date', 'expiry_date' => 'nullable|date',
            'reference' => 'nullable|string|max:60', 'tax_mode' => 'required|in:exclusive,inclusive', 'notes' => 'nullable|string|max:1000',
        ]);
        $totals = DocumentCalculator::compute($rows, $data['tax_mode'], $cid);
        $number = DocumentCalculator::nextNumber(Quote::class, 'QT', $cid);
        $quote = Quote::create([
            'company_id' => $cid, 'contact_id' => $data['contact_id'], 'number' => $number,
            'date' => $data['date'], 'expiry_date' => $data['expiry_date'] ?? null, 'reference' => $data['reference'] ?? null,
            'tax_mode' => $data['tax_mode'], 'notes' => $data['notes'] ?? null,
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => $this->headerTaxId($totals), 'vat_rate' => $this->headerTaxRate($totals),
            'status' => $request->input('action') === 'send' ? 'Sent' : 'Draft',
        ]);
        $quote->lines()->createMany($totals['lines']);
        return response()->json(['data' => $this->docArray($quote->fresh(), true)], 201);
    }

    public function updateQuote(Request $request, string $number)
    {
        $cid = $this->cid($request);
        $quote = Quote::where('company_id', $cid)->where('number', $number)->firstOrFail();
        if ($quote->status === 'Invoiced') {
            return response()->json(['message' => 'This quote is already converted to an invoice.'], 422);
        }
        $rows = $this->lineRows($request);
        if ($rows === null) {
            return response()->json(['message' => 'Add at least one line with a description or an item.'], 422);
        }
        $data = $request->validate([
            'contact_id' => 'required|exists:contacts,id', 'date' => 'required|date', 'expiry_date' => 'nullable|date',
            'reference' => 'nullable|string|max:60', 'tax_mode' => 'required|in:exclusive,inclusive', 'notes' => 'nullable|string|max:1000',
        ]);
        $totals = DocumentCalculator::compute($rows, $data['tax_mode'], $cid);
        $quote->update([
            'contact_id' => $data['contact_id'], 'date' => $data['date'], 'expiry_date' => $data['expiry_date'] ?? null,
            'reference' => $data['reference'] ?? null, 'tax_mode' => $data['tax_mode'], 'notes' => $data['notes'] ?? null,
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => $this->headerTaxId($totals), 'vat_rate' => $this->headerTaxRate($totals),
        ]);
        $quote->lines()->delete();
        $quote->lines()->createMany($totals['lines']);
        return response()->json(['data' => $this->docArray($quote->fresh(), true)]);
    }

    public function quoteAction(Request $request, string $number, string $action)
    {
        $quote = Quote::with('lines')->where('company_id', $this->cid($request))->where('number', $number)->firstOrFail();
        if ($action === 'mark-sent' && $quote->status === 'Draft') {
            $quote->update(['status' => 'Sent']);
        } elseif ($action === 'accept' && in_array($quote->status, ['Sent', 'Draft'], true)) {
            $quote->update(['status' => 'Accepted']);
        } elseif ($action === 'decline' && in_array($quote->status, ['Sent', 'Draft'], true)) {
            $quote->update(['status' => 'Declined']);
        } elseif ($action === 'convert') {
            if ($quote->status === 'Invoiced') {
                return response()->json(['message' => 'This quote was already converted.'], 422);
            }
            $invoice = $this->convertToInvoice($quote);
            return response()->json(['data' => $this->docArray($invoice, true), 'quote' => $this->docArray($quote->fresh(), true)]);
        }
        return response()->json(['data' => $this->docArray($quote->fresh(), true)]);
    }

    private function convertToInvoice(Quote|DeliveryChallan $doc): Invoice
    {
        $cid = $doc->company_id;
        $rows = $doc->lines->map(fn ($l) => [
            'item_id' => $l->item_id, 'description' => $l->description, 'quantity' => (float) $l->quantity,
            'rate' => (float) $l->rate, 'discount_pct' => (float) $l->discount_pct, 'tax_id' => $l->tax_id,
        ])->all();
        $totals = DocumentCalculator::compute($rows, $doc->tax_mode, $cid);
        $number = DocumentCalculator::nextNumber(Invoice::class, 'INV', $cid);
        $invoice = Invoice::create([
            'company_id' => $cid, 'contact_id' => $doc->contact_id, 'number' => $number,
            'date' => now()->toDateString(), 'due_date' => now()->toDateString(),
            'tax_mode' => $doc->tax_mode, 'notes' => $doc->notes,
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => $this->headerTaxId($totals), 'vat_rate' => $this->headerTaxRate($totals), 'status' => 'Draft',
        ]);
        $invoice->lines()->createMany($totals['lines']);
        Poster::invoice($invoice);
        $doc->update(['status' => 'Invoiced', 'invoice_id' => $invoice->id]);
        return $invoice;
    }

    public function destroyQuote(Request $request, string $number)
    {
        $quote = Quote::where('company_id', $this->cid($request))->where('number', $number)->firstOrFail();
        $quote->delete();
        return response()->json(['message' => "Quote {$number} deleted."]);
    }

    public function challans(Request $request) { return $this->listDocs(DeliveryChallan::class, $request); }
    public function challan(Request $request, string $number) { return response()->json(['data' => $this->docArray($this->find(DeliveryChallan::class, $request, $number), true)]); }

    public function storeChallan(Request $request)
    {
        $cid = $this->cid($request);
        $rows = $this->lineRows($request);
        if ($rows === null) {
            return response()->json(['message' => 'Add at least one line with a description or an item.'], 422);
        }
        $data = $request->validate([
            'contact_id' => 'required|exists:contacts,id', 'date' => 'required|date',
            'reference' => 'nullable|string|max:60', 'tax_mode' => 'required|in:exclusive,inclusive', 'notes' => 'nullable|string|max:1000',
        ]);
        $totals = DocumentCalculator::compute($rows, $data['tax_mode'], $cid);
        $number = DocumentCalculator::nextNumber(DeliveryChallan::class, 'DC', $cid);
        $challan = DeliveryChallan::create([
            'company_id' => $cid, 'contact_id' => $data['contact_id'], 'number' => $number,
            'date' => $data['date'], 'reference' => $data['reference'] ?? null,
            'tax_mode' => $data['tax_mode'], 'notes' => $data['notes'] ?? null,
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => $this->headerTaxId($totals), 'vat_rate' => $this->headerTaxRate($totals), 'status' => 'Draft',
        ]);
        $challan->lines()->createMany($totals['lines']);
        return response()->json(['data' => $this->docArray($challan->fresh(), true)], 201);
    }

    public function updateChallan(Request $request, string $number)
    {
        $cid = $this->cid($request);
        $challan = DeliveryChallan::where('company_id', $cid)->where('number', $number)->firstOrFail();
        if ($challan->status === 'Invoiced') {
            return response()->json(['message' => 'This challan is already converted to an invoice.'], 422);
        }
        $rows = $this->lineRows($request);
        if ($rows === null) {
            return response()->json(['message' => 'Add at least one line with a description or an item.'], 422);
        }
        $data = $request->validate([
            'contact_id' => 'required|exists:contacts,id', 'date' => 'required|date',
            'reference' => 'nullable|string|max:60', 'tax_mode' => 'required|in:exclusive,inclusive', 'notes' => 'nullable|string|max:1000',
        ]);
        $totals = DocumentCalculator::compute($rows, $data['tax_mode'], $cid);
        $challan->update([
            'contact_id' => $data['contact_id'], 'date' => $data['date'], 'reference' => $data['reference'] ?? null,
            'tax_mode' => $data['tax_mode'], 'notes' => $data['notes'] ?? null,
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => $this->headerTaxId($totals), 'vat_rate' => $this->headerTaxRate($totals),
        ]);
        $challan->lines()->delete();
        $challan->lines()->createMany($totals['lines']);
        return response()->json(['data' => $this->docArray($challan->fresh(), true)]);
    }

    public function challanAction(Request $request, string $number, string $action)
    {
        $challan = DeliveryChallan::with('lines')->where('company_id', $this->cid($request))->where('number', $number)->firstOrFail();
        if ($action === 'dispatch' && $challan->status === 'Draft') {
            $challan->update(['status' => 'Dispatched']);
        } elseif ($action === 'deliver' && in_array($challan->status, ['Draft', 'Dispatched'], true)) {
            $challan->update(['status' => 'Delivered']);
        } elseif ($action === 'convert') {
            if ($challan->status === 'Invoiced') {
                return response()->json(['message' => 'This challan was already converted.'], 422);
            }
            $invoice = $this->convertToInvoice($challan);
            return response()->json(['data' => $this->docArray($invoice, true), 'challan' => $this->docArray($challan->fresh(), true)]);
        }
        return response()->json(['data' => $this->docArray($challan->fresh(), true)]);
    }

    public function destroyChallan(Request $request, string $number)
    {
        $challan = DeliveryChallan::where('company_id', $this->cid($request))->where('number', $number)->firstOrFail();
        $challan->delete();
        return response()->json(['message' => "Delivery challan {$number} deleted."]);
    }

    // ---- Payments ----------------------------------------------------------

    public function payments(Request $request, string $type)
    {
        $payments = Payment::with(['contact', 'invoice', 'bill', 'bankAccount'])
            ->where('company_id', $this->cid($request))->where('type', $type)
            ->orderByDesc('date')->orderByDesc('id')->get();
        return response()->json(['data' => $payments->map(fn ($p) => [
            'id' => $p->id, 'number' => $p->number, 'date' => $p->date?->format('Y-m-d'), 'amount' => (float) $p->amount, 'mode' => $p->mode,
            'contact' => $p->contact->name ?? null, 'reference' => $p->reference, 'notes' => $p->notes,
            'document' => $p->invoice->number ?? $p->bill->number ?? null,
            'documents' => $p->allocations->map(fn ($a) => $a->invoice?->number ?? $a->bill?->number)->filter()->values()->all(),
            'unused' => $p->unused(), 'bank_charges' => (float) ($p->bank_charges ?? 0),
            'bank_account' => $p->bankAccount->bank_name ?? null,
        ])->all()]);
    }

    public function storePayment(Request $request)
    {
        $cid = $this->cid($request);
        $data = $request->validate([
            'document' => 'required|string', 'amount' => 'required|numeric|min:0.01', 'date' => 'required|date',
            'mode' => 'required|in:Cash,Bank Transfer,Card,Cheque', 'bank_account_id' => 'nullable|exists:bank_accounts,id',
            'reference' => 'nullable|string|max:60', 'notes' => 'nullable|string|max:500',
        ]);
        [$kind, $id] = explode(':', $data['document']);
        $doc = $kind === 'invoice'
            ? Invoice::where('company_id', $cid)->findOrFail($id)
            : Bill::where('company_id', $cid)->findOrFail($id);
        if ($doc->status === 'Draft') {
            return response()->json(['message' => 'Draft documents cannot take payments. Mark the document as sent or open first.'], 422);
        }
        if ((float) $data['amount'] > $doc->balanceDue()) {
            return response()->json(['message' => 'The amount is more than the balance due of SAR '.number_format($doc->balanceDue(), 2).'.'], 422);
        }
        $account = ! empty($data['bank_account_id']) ? BankAccount::where('company_id', $cid)->find($data['bank_account_id']) : null;
        $payMax = 0;
        foreach (Payment::where('company_id', $cid)->pluck('number') as $n) {
            if (preg_match('/(\d+)$/', (string) $n, $m)) {
                $payMax = max($payMax, (int) $m[1]);
            }
        }
        $payment = Payment::create([
            'company_id' => $cid, 'number' => (string) ($payMax + 1), 'type' => $kind === 'invoice' ? 'received' : 'made', 'contact_id' => $doc->contact_id,
            'invoice_id' => $kind === 'invoice' ? $doc->id : null, 'bill_id' => $kind === 'bill' ? $doc->id : null,
            'date' => $data['date'], 'amount' => $data['amount'], 'mode' => $data['mode'],
            'bank_account_id' => $account?->id, 'reference' => $data['reference'] ?? null, 'notes' => $data['notes'] ?? null,
        ]);
        $doc->increment('amount_paid', $data['amount']);
        \App\Models\PaymentAllocation::create([
            'company_id' => $cid, 'payment_id' => $payment->id,
            'invoice_id' => $kind === 'invoice' ? $doc->id : null, 'bill_id' => $kind === 'bill' ? $doc->id : null,
            'amount' => $data['amount'],
        ]);
        if ($account) {
            $account->increment('balance', $payment->type === 'received' ? $data['amount'] : -$data['amount']);
            BankTransaction::create([
                'bank_account_id' => $account->id, 'date' => $data['date'],
                'description' => ($payment->type === 'received' ? 'Payment received' : 'Payment made').' · '.$doc->number.' · '.($doc->contact->name ?? ''),
                'amount' => $payment->type === 'received' ? $data['amount'] : -$data['amount'],
                'category' => $payment->type === 'received' ? 'Customer Payment' : 'Supplier Payment',
                'source' => 'payment', 'counted' => true, 'matched_ref' => $doc->number, 'payment_id' => $payment->id,
            ]);
        }
        $doc->refresh();
        $doc->refreshStatus();
        Poster::payment($payment);
        \App\Support\Notifier::paymentReceived($payment);
        return response()->json(['data' => ['id' => $payment->id, 'amount' => (float) $payment->amount]], 201);
    }

    public function destroyPayment(Request $request, int $id)
    {
        $payment = Payment::where('company_id', $this->cid($request))->findOrFail($id);
        $doc = $payment->invoice_id ? Invoice::find($payment->invoice_id) : Bill::find($payment->bill_id);
        Poster::unpost('payment', $payment->id);
        if ($payment->bank_account_id) {
            $account = BankAccount::find($payment->bank_account_id);
            if ($account) {
                $account->decrement('balance', $payment->type === 'received' ? $payment->amount : -$payment->amount);
            }
            BankTransaction::where('payment_id', $payment->id)->delete();
        }
        if ($doc) {
            $doc->decrement('amount_paid', $payment->amount);
            $doc->refreshStatus();
        }
        $payment->delete();
        return response()->json(['message' => 'Payment deleted.']);
    }
}
