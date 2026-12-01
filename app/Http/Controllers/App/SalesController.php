<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\Tax;
use App\Support\CurrentCompany;
use App\Support\Locks;
use App\Support\Poster;
use App\Support\DocumentCalculator;
use App\Support\Fatoora\FatooraService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class SalesController extends Controller
{
    public function index()
    {
        $cid = CurrentCompany::id();
        $invoices = Invoice::with('contact')->where('company_id', $cid)->orderByDesc('date')->get()->map(fn ($i) => [
            'number' => $i->number, 'contact' => $i->contact->name ?? '', 'date' => $i->date,
            'due_date' => $i->due_date, 'net' => $i->net, 'vat' => $i->vat_amount, 'gross' => $i->gross,
            'status' => $i->status, 'balance' => $i->balanceDue(),
        ]);
        $stats = [
            'count' => $invoices->count(),
            'gross' => $invoices->sum('gross'),
            'vat' => $invoices->sum('vat'),
            'balance' => $invoices->sum('balance'),
            'drafts' => $invoices->where('status', 'Draft')->count(),
        ];
        return view('app.sales.index', ['invoices' => $invoices, 'stats' => $stats]);
    }

    public function create()
    {
        $cid = CurrentCompany::id();
        return view('app.sales.create', [
            'contacts' => Contact::where('company_id', $cid)->whereIn('type', ['Customer', 'Both'])->get(),
            'taxes' => $this->taxes($cid),
            'items' => $this->items($cid),
        ]);
    }

    public function store(Request $request)
    {
        $cid = CurrentCompany::id();
        if (Locks::blocked('Sales', $request->input('date'))) {
            return back()->withInput()->with('error', Locks::message('Sales'));
        }
        $rows = $this->lineRows($request);
        if ($rows === null) {
            return back()->withInput()->with('error', 'Add at least one line with a description or an item.');
        }
        $data = $request->validate([
            'contact_id' => 'required|exists:contacts,id',
            'date' => 'required|date',
            'due_date' => 'nullable|date',
            'tax_mode' => 'required|in:exclusive,inclusive',
            'invoice_kind' => 'nullable|in:auto,standard,simplified',
            'transaction_type' => 'nullable|in:standard,nominal,export,summary',
            'notes' => 'nullable|string|max:1000', 'order_number' => 'nullable|string|max:60', 'terms' => 'nullable|string|max:40', 'supply_date' => 'nullable|date', 'salesperson' => 'nullable|string|max:80', 'subject' => 'nullable|string|max:255', 'terms_conditions' => 'nullable|string|max:2000',
        ]);
        $totals = DocumentCalculator::compute($rows, $data['tax_mode'], $cid);
        $number = DocumentCalculator::nextNumber(Invoice::class, 'INV', $cid);
        $invoice = Invoice::create([
            'company_id' => $cid, 'contact_id' => $data['contact_id'], 'number' => $number,
            'date' => $data['date'], 'due_date' => $data['due_date'] ?? $data['date'],
            'tax_mode' => $data['tax_mode'], 'notes' => $data['notes'] ?? null, 'order_number' => $data['order_number'] ?? null, 'terms' => $data['terms'] ?? null, 'supply_date' => $data['supply_date'] ?? null, 'salesperson' => $data['salesperson'] ?? null, 'subject' => $data['subject'] ?? null, 'terms_conditions' => $data['terms_conditions'] ?? null,
            'invoice_kind' => $data['invoice_kind'] ?? 'auto', 'transaction_type' => $data['transaction_type'] ?? 'standard',
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => $this->headerTaxId($totals), 'vat_rate' => $this->headerTaxRate($totals),
            'status' => $request->input('action') === 'send' ? 'Sent' : 'Draft',
        ]);
        $invoice->lines()->createMany($totals['lines']);
        Poster::invoice($invoice);
        FatooraService::finalizeInvoice($invoice);
        $msg = $invoice->status === 'Sent' ? "Invoice {$number} saved and marked as sent." : "Invoice {$number} saved as draft.";
        return redirect()->route('app.sales.show', $number)->with('success', $msg);
    }

    public function show(string $number)
    {
        $invoice = Invoice::with(['contact', 'lines.tax', 'lines.item', 'payments.contact', 'payments.bankAccount', 'creditApplications.creditNote'])
            ->where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        FatooraService::finalizeInvoice($invoice);
        $invoice->refresh();
        $unusedPayments = $invoice->contact_id
            ? \App\Models\Payment::where('company_id', $invoice->company_id)->where('contact_id', $invoice->contact_id)->where('type', 'received')->orderByDesc('date')->get()->filter(fn ($p) => $p->unused() > 0)->values()
            : collect();
        $summary = [];
        foreach ($invoice->lines as $line) {
            $key = (string) (float) $line->tax_rate;
            $summary[$key] ??= ['rate' => (float) $line->tax_rate, 'name' => $line->tax->name ?? 'No tax', 'taxable' => 0.0, 'tax' => 0.0];
            $summary[$key]['taxable'] += (float) $line->net_amount;
            $summary[$key]['tax'] += (float) $line->tax_amount;
        }
        return view('app.sales.show', ['invoice' => $invoice, 'taxSummary' => array_values($summary), 'unusedPayments' => $unusedPayments]);
    }

    public function edit(string $number)
    {
        $cid = CurrentCompany::id();
        $invoice = Invoice::with('lines')->where('company_id', $cid)->where('number', $number)->firstOrFail();
        if ($invoice->fatoora_uuid) {
            return redirect()->route('app.sales.show', $number)->with('error', 'This invoice is already issued for Fatoora (UUID '.$invoice->fatoora_uuid.'), so it cannot be edited. Issue a credit note if something needs correcting.');
        }
        if ((float) $invoice->amount_paid > 0 || (float) $invoice->credit_applied > 0) {
            return redirect()->route('app.sales.show', $number)->with('error', 'This invoice has payments or credits applied, so it cannot be edited. Delete those first.');
        }
        return view('app.sales.edit', [
            'invoice' => $invoice,
            'contacts' => Contact::where('company_id', $cid)->whereIn('type', ['Customer', 'Both'])->get(),
            'taxes' => $this->taxes($cid),
            'items' => $this->items($cid),
        ]);
    }

    public function update(Request $request, string $number)
    {
        $cid = CurrentCompany::id();
        $invoice = Invoice::where('company_id', $cid)->where('number', $number)->firstOrFail();
        if (Locks::blocked('Sales', $invoice->date)) {
            return redirect()->route('app.sales.show', $number)->with('error', Locks::message('Sales'));
        }
        if ($invoice->fatoora_uuid) {
            return redirect()->route('app.sales.show', $number)->with('error', 'This invoice is already issued for Fatoora (UUID '.$invoice->fatoora_uuid.'), so it cannot be edited. Issue a credit note if something needs correcting.');
        }
        if ((float) $invoice->amount_paid > 0 || (float) $invoice->credit_applied > 0) {
            return redirect()->route('app.sales.show', $number)->with('error', 'This invoice has payments or credits applied, so it cannot be edited. Delete those first.');
        }
        $rows = $this->lineRows($request);
        if ($rows === null) {
            return back()->withInput()->with('error', 'Add at least one line with a description or an item.');
        }
        $data = $request->validate([
            'contact_id' => 'required|exists:contacts,id',
            'date' => 'required|date',
            'due_date' => 'nullable|date',
            'tax_mode' => 'required|in:exclusive,inclusive',
            'invoice_kind' => 'nullable|in:auto,standard,simplified',
            'transaction_type' => 'nullable|in:standard,nominal,export,summary',
            'notes' => 'nullable|string|max:1000', 'order_number' => 'nullable|string|max:60', 'terms' => 'nullable|string|max:40', 'supply_date' => 'nullable|date', 'salesperson' => 'nullable|string|max:80', 'subject' => 'nullable|string|max:255', 'terms_conditions' => 'nullable|string|max:2000',
        ]);
        $totals = DocumentCalculator::compute($rows, $data['tax_mode'], $cid);
        $invoice->update([
            'contact_id' => $data['contact_id'], 'date' => $data['date'], 'due_date' => $data['due_date'] ?? $data['date'],
            'tax_mode' => $data['tax_mode'], 'notes' => $data['notes'] ?? null, 'order_number' => $data['order_number'] ?? null, 'terms' => $data['terms'] ?? null, 'supply_date' => $data['supply_date'] ?? null, 'salesperson' => $data['salesperson'] ?? null, 'subject' => $data['subject'] ?? null, 'terms_conditions' => $data['terms_conditions'] ?? null,
            'invoice_kind' => $data['invoice_kind'] ?? 'auto', 'transaction_type' => $data['transaction_type'] ?? 'standard',
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => $this->headerTaxId($totals), 'vat_rate' => $this->headerTaxRate($totals),
        ]);
        $invoice->lines()->delete();
        $invoice->lines()->createMany($totals['lines']);
        $invoice->refreshStatus();
        Poster::invoice($invoice->fresh());
        return redirect()->route('app.sales.show', $number)->with('success', 'Invoice updated successfully.');
    }

    public function markSent(string $number)
    {
        $invoice = Invoice::where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        if ($invoice->status === 'Draft') {
            $invoice->update(['status' => 'Sent']);
            Poster::invoice($invoice->fresh());
            FatooraService::finalizeInvoice($invoice->fresh());
        }
        return redirect()->route('app.sales.show', $number)->with('success', "Invoice {$number} marked as sent.");
    }

    public function pdf(string $number)
    {
        $cid = CurrentCompany::id();
        $invoice = Invoice::with(['contact', 'lines.tax', 'lines.item'])->where('company_id', $cid)->where('number', $number)->firstOrFail();
        FatooraService::finalizeInvoice($invoice);
        $invoice->refresh();
        $unusedPayments = $invoice->contact_id
            ? \App\Models\Payment::where('company_id', $invoice->company_id)->where('contact_id', $invoice->contact_id)->where('type', 'received')->orderByDesc('date')->get()->filter(fn ($p) => $p->unused() > 0)->values()
            : collect();
        $company = \App\Models\Company::find($cid);
        $qr = $invoice->fatoora_qr ? 'data:image/png;base64,'.base64_encode(FatooraService::qrPngBytes($invoice->fatoora_qr)) : null;
        return Pdf::loadView('app.sales.pdf', ['invoice' => $invoice, 'company' => $company, 'qr' => $qr])
            ->setPaper('a4')->download("mizan-{$number}.pdf");
    }

    /** Email the invoice PDF to the customer on the contact record. */
    public function email(Request $request, string $number)
    {
        $invoice = Invoice::where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        [$ok, $message] = \App\Support\Notifier::invoice($invoice, $request->input('email') ?: null);
        return back()->with($ok ? 'success' : 'error', $message);
    }

    public function destroy(string $number)
    {
        $invoice = Invoice::where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        if (Locks::blocked('Sales', $invoice->date)) {
            return redirect()->route('app.sales.show', $number)->with('error', Locks::message('Sales'));
        }
        if ($invoice->fatoora_uuid) {
            return redirect()->route('app.sales.show', $number)->with('error', 'This invoice is already issued for Fatoora (UUID '.$invoice->fatoora_uuid.'), so it cannot be deleted. Issue a credit note if something needs correcting.');
        }
        Poster::unpost('invoice', $invoice->id);
        $invoice->delete();
        return redirect()->route('app.sales.index')->with('success', "Invoice {$number} deleted.");
    }

    private function taxes(int $cid)
    {
        return Tax::where('company_id', $cid)->where('is_active', true)->orderByDesc('is_default')->get();
    }

    private function items(int $cid)
    {
        return Item::where('company_id', $cid)->where('is_active', true)->orderBy('name')->get();
    }

    /** The submitted line rows, minus completely empty ones. Null when nothing real was entered. */
    private function lineRows(Request $request): ?array
    {
        $rows = collect($request->input('lines', []))->filter(function ($row) {
            return ! empty($row['item_id']) || trim((string) ($row['description'] ?? '')) !== '' || (float) ($row['rate'] ?? 0) > 0;
        })->values()->all();
        return $rows === [] ? null : $rows;
    }

    private function headerTaxId(array $totals): ?int
    {
        $best = collect($totals['lines'])->sortByDesc('net_amount')->firstWhere('tax_id', '!=', null);
        return $best['tax_id'] ?? null;
    }

    private function headerTaxRate(array $totals): float
    {
        $best = collect($totals['lines'])->sortByDesc('net_amount')->firstWhere('tax_id', '!=', null);
        return $best ? (float) $best['tax_rate'] : 0.0;
    }
}
