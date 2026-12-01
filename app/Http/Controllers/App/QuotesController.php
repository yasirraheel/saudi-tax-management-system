<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Controllers\App\Concerns\HandlesDocumentLines;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Invoice;
use App\Models\Quote;
use App\Support\CurrentCompany;
use App\Support\DocumentCalculator;
use App\Support\Poster;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class QuotesController extends Controller
{
    use HandlesDocumentLines;

    public function index()
    {
        $cid = CurrentCompany::id();
        $quotes = Quote::with('contact')->where('company_id', $cid)->orderByDesc('date')->get();
        $stats = [
            'count' => $quotes->count(),
            'gross' => $quotes->sum('gross'),
            'sent' => $quotes->where('status', 'Sent')->count(),
            'accepted' => $quotes->where('status', 'Accepted')->count(),
        ];
        return view('app.quotes.index', ['quotes' => $quotes, 'stats' => $stats]);
    }

    public function create()
    {
        $cid = CurrentCompany::id();
        return view('app.quotes.create', [
            'contacts' => Contact::where('company_id', $cid)->whereIn('type', ['Customer', 'Both'])->get(),
            'taxes' => $this->taxes($cid),
            'items' => $this->items($cid),
        ]);
    }

    public function store(Request $request)
    {
        $cid = CurrentCompany::id();
        $rows = $this->lineRows($request);
        if ($rows === null) {
            return back()->withInput()->with('error', 'Add at least one line with a description or an item.');
        }
        $data = $this->validateQuote($request);
        $totals = DocumentCalculator::compute($rows, $data['tax_mode'], $cid);
        $number = DocumentCalculator::nextNumber(Quote::class, 'QT', $cid);
        $quote = Quote::create([
            'company_id' => $cid, 'contact_id' => $data['contact_id'], 'number' => $number,
            'date' => $data['date'], 'expiry_date' => $data['expiry_date'] ?? null, 'reference' => $data['reference'] ?? null,
            'tax_mode' => $data['tax_mode'], 'notes' => $data['notes'] ?? null, 'salesperson' => $data['salesperson'] ?? null, 'subject' => $data['subject'] ?? null, 'terms_conditions' => $data['terms_conditions'] ?? null,
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => $this->headerTaxId($totals), 'vat_rate' => $this->headerTaxRate($totals),
            'status' => $request->input('action') === 'send' ? 'Sent' : 'Draft',
        ]);
        $quote->lines()->createMany($totals['lines']);
        $msg = $quote->status === 'Sent' ? "Quote {$number} saved and marked as sent." : "Quote {$number} saved as draft.";
        return redirect()->route('app.quotes.show', $number)->with('success', $msg);
    }

    public function show(string $number)
    {
        $quote = Quote::with(['contact', 'lines.tax', 'lines.item', 'invoice'])
            ->where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        return view('app.quotes.show', ['quote' => $quote, 'taxSummary' => $this->taxSummary($quote)]);
    }

    public function edit(string $number)
    {
        $cid = CurrentCompany::id();
        $quote = Quote::with('lines')->where('company_id', $cid)->where('number', $number)->firstOrFail();
        if ($quote->status === 'Invoiced') {
            return redirect()->route('app.quotes.show', $number)->with('error', 'This quote has been converted to an invoice, so it can no longer be edited.');
        }
        return view('app.quotes.edit', [
            'quote' => $quote,
            'contacts' => Contact::where('company_id', $cid)->whereIn('type', ['Customer', 'Both'])->get(),
            'taxes' => $this->taxes($cid),
            'items' => $this->items($cid),
        ]);
    }

    public function update(Request $request, string $number)
    {
        $cid = CurrentCompany::id();
        $quote = Quote::where('company_id', $cid)->where('number', $number)->firstOrFail();
        if ($quote->status === 'Invoiced') {
            return redirect()->route('app.quotes.show', $number)->with('error', 'This quote has been converted to an invoice, so it can no longer be edited.');
        }
        $rows = $this->lineRows($request);
        if ($rows === null) {
            return back()->withInput()->with('error', 'Add at least one line with a description or an item.');
        }
        $data = $this->validateQuote($request);
        $totals = DocumentCalculator::compute($rows, $data['tax_mode'], $cid);
        $quote->update([
            'contact_id' => $data['contact_id'], 'date' => $data['date'], 'expiry_date' => $data['expiry_date'] ?? null,
            'reference' => $data['reference'] ?? null, 'tax_mode' => $data['tax_mode'], 'notes' => $data['notes'] ?? null, 'salesperson' => $data['salesperson'] ?? null, 'subject' => $data['subject'] ?? null, 'terms_conditions' => $data['terms_conditions'] ?? null, 'salesperson' => $data['salesperson'] ?? null, 'subject' => $data['subject'] ?? null, 'terms_conditions' => $data['terms_conditions'] ?? null,
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => $this->headerTaxId($totals), 'vat_rate' => $this->headerTaxRate($totals),
        ]);
        $quote->lines()->delete();
        $quote->lines()->createMany($totals['lines']);
        return redirect()->route('app.quotes.show', $number)->with('success', 'Quote updated successfully.');
    }

    public function markSent(string $number)
    {
        $quote = $this->find($number);
        if ($quote->status === 'Draft') {
            $quote->update(['status' => 'Sent']);
        }
        return redirect()->route('app.quotes.show', $number)->with('success', "Quote {$number} marked as sent.");
    }

    public function accept(string $number)
    {
        $quote = $this->find($number);
        if (in_array($quote->status, ['Sent', 'Draft'], true)) {
            $quote->update(['status' => 'Accepted']);
        }
        return redirect()->route('app.quotes.show', $number)->with('success', "Quote {$number} marked as accepted.");
    }

    public function decline(string $number)
    {
        $quote = $this->find($number);
        if (in_array($quote->status, ['Sent', 'Draft'], true)) {
            $quote->update(['status' => 'Declined']);
        }
        return redirect()->route('app.quotes.show', $number)->with('success', "Quote {$number} marked as declined.");
    }

    public function convert(string $number)
    {
        $cid = CurrentCompany::id();
        $quote = Quote::with('lines')->where('company_id', $cid)->where('number', $number)->firstOrFail();
        if ($quote->status === 'Invoiced' && $quote->invoice) {
            return redirect()->route('app.sales.show', $quote->invoice->number)->with('error', "Quote {$number} was already converted to invoice {$quote->invoice->number}.");
        }
        $totals = DocumentCalculator::compute($this->plainRows($quote->lines), $quote->tax_mode, $cid);
        $invNumber = DocumentCalculator::nextNumber(Invoice::class, 'INV', $cid);
        $invoice = Invoice::create([
            'company_id' => $cid, 'contact_id' => $quote->contact_id, 'number' => $invNumber,
            'date' => now()->toDateString(), 'due_date' => now()->toDateString(),
            'tax_mode' => $quote->tax_mode, 'notes' => $quote->notes, 'subject' => $quote->subject, 'terms_conditions' => $quote->terms_conditions, 'salesperson' => $quote->salesperson,
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => $this->headerTaxId($totals), 'vat_rate' => $this->headerTaxRate($totals),
            'status' => 'Draft',
        ]);
        $invoice->lines()->createMany($totals['lines']);
        Poster::invoice($invoice);
        $quote->update(['status' => 'Invoiced', 'invoice_id' => $invoice->id]);
        return redirect()->route('app.sales.show', $invNumber)->with('success', "Quote {$number} converted to invoice {$invNumber} (draft).");
    }

    public function pdf(string $number)
    {
        $cid = CurrentCompany::id();
        $quote = Quote::with(['contact', 'lines.tax', 'lines.item'])->where('company_id', $cid)->where('number', $number)->firstOrFail();
        $company = Company::find($cid);
        return Pdf::loadView('app.quotes.pdf', ['quote' => $quote, 'company' => $company])
            ->setPaper('a4')->download("mizan-{$number}.pdf");
    }

    public function destroy(string $number)
    {
        $quote = $this->find($number);
        $quote->delete();
        return redirect()->route('app.quotes.index')->with('success', "Quote {$number} deleted.");
    }

    private function find(string $number): Quote
    {
        return Quote::where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
    }

    private function validateQuote(Request $request): array
    {
        return $request->validate([
            'contact_id' => 'required|exists:contacts,id',
            'date' => 'required|date',
            'expiry_date' => 'nullable|date',
            'reference' => 'nullable|string|max:100',
            'tax_mode' => 'required|in:exclusive,inclusive',
            'notes' => 'nullable|string|max:1000', 'salesperson' => 'nullable|string|max:80', 'subject' => 'nullable|string|max:255', 'terms_conditions' => 'nullable|string|max:2000',
        ]);
    }

    private function taxSummary(Quote $quote): array
    {
        $summary = [];
        foreach ($quote->lines as $line) {
            $key = (string) (float) $line->tax_rate;
            $summary[$key] ??= ['rate' => (float) $line->tax_rate, 'name' => $line->tax->name ?? 'No tax', 'taxable' => 0.0, 'tax' => 0.0];
            $summary[$key]['taxable'] += (float) $line->net_amount;
            $summary[$key]['tax'] += (float) $line->tax_amount;
        }
        return array_values($summary);
    }
}
