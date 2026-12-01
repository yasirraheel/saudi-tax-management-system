<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Controllers\App\Concerns\HandlesDocumentLines;
use App\Models\Company;
use App\Models\Contact;
use App\Models\DeliveryChallan;
use App\Models\Invoice;
use App\Support\CurrentCompany;
use App\Support\DocumentCalculator;
use App\Support\Poster;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ChallansController extends Controller
{
    use HandlesDocumentLines;

    public function index()
    {
        $cid = CurrentCompany::id();
        $challans = DeliveryChallan::with('contact')->where('company_id', $cid)->orderByDesc('date')->get();
        $stats = [
            'count' => $challans->count(),
            'gross' => $challans->sum('gross'),
            'dispatched' => $challans->where('status', 'Dispatched')->count(),
            'delivered' => $challans->where('status', 'Delivered')->count(),
        ];
        return view('app.challans.index', ['challans' => $challans, 'stats' => $stats]);
    }

    public function create()
    {
        $cid = CurrentCompany::id();
        return view('app.challans.create', [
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
        $data = $this->validateChallan($request);
        $totals = DocumentCalculator::compute($rows, $data['tax_mode'], $cid);
        $number = DocumentCalculator::nextNumber(DeliveryChallan::class, 'DC', $cid);
        $challan = DeliveryChallan::create([
            'company_id' => $cid, 'contact_id' => $data['contact_id'], 'number' => $number,
            'date' => $data['date'], 'reference' => $data['reference'] ?? null,
            'tax_mode' => $data['tax_mode'], 'notes' => $data['notes'] ?? null, 'challan_type' => $data['challan_type'] ?? null, 'terms_conditions' => $data['terms_conditions'] ?? null,
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => $this->headerTaxId($totals), 'vat_rate' => $this->headerTaxRate($totals),
            'status' => 'Draft',
        ]);
        $challan->lines()->createMany($totals['lines']);
        return redirect()->route('app.challans.show', $number)->with('success', "Delivery challan {$number} saved as draft.");
    }

    public function show(string $number)
    {
        $challan = DeliveryChallan::with(['contact', 'lines.tax', 'lines.item', 'invoice'])
            ->where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        return view('app.challans.show', ['challan' => $challan, 'taxSummary' => $this->taxSummary($challan)]);
    }

    public function edit(string $number)
    {
        $cid = CurrentCompany::id();
        $challan = DeliveryChallan::with('lines')->where('company_id', $cid)->where('number', $number)->firstOrFail();
        if ($challan->status === 'Invoiced') {
            return redirect()->route('app.challans.show', $number)->with('error', 'This challan has been converted to an invoice, so it can no longer be edited.');
        }
        return view('app.challans.edit', [
            'challan' => $challan,
            'contacts' => Contact::where('company_id', $cid)->whereIn('type', ['Customer', 'Both'])->get(),
            'taxes' => $this->taxes($cid),
            'items' => $this->items($cid),
        ]);
    }

    public function update(Request $request, string $number)
    {
        $cid = CurrentCompany::id();
        $challan = DeliveryChallan::where('company_id', $cid)->where('number', $number)->firstOrFail();
        if ($challan->status === 'Invoiced') {
            return redirect()->route('app.challans.show', $number)->with('error', 'This challan has been converted to an invoice, so it can no longer be edited.');
        }
        $rows = $this->lineRows($request);
        if ($rows === null) {
            return back()->withInput()->with('error', 'Add at least one line with a description or an item.');
        }
        $data = $this->validateChallan($request);
        $totals = DocumentCalculator::compute($rows, $data['tax_mode'], $cid);
        $challan->update([
            'contact_id' => $data['contact_id'], 'date' => $data['date'], 'reference' => $data['reference'] ?? null,
            'tax_mode' => $data['tax_mode'], 'notes' => $data['notes'] ?? null, 'challan_type' => $data['challan_type'] ?? null, 'terms_conditions' => $data['terms_conditions'] ?? null,
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => $this->headerTaxId($totals), 'vat_rate' => $this->headerTaxRate($totals),
        ]);
        $challan->lines()->delete();
        $challan->lines()->createMany($totals['lines']);
        return redirect()->route('app.challans.show', $number)->with('success', 'Delivery challan updated successfully.');
    }

    public function markDispatched(string $number)
    {
        $challan = $this->find($number);
        if ($challan->status === 'Draft') {
            $challan->update(['status' => 'Dispatched']);
        }
        return redirect()->route('app.challans.show', $number)->with('success', "Challan {$number} marked as dispatched.");
    }

    public function markDelivered(string $number)
    {
        $challan = $this->find($number);
        if (in_array($challan->status, ['Draft', 'Dispatched'], true)) {
            $challan->update(['status' => 'Delivered']);
        }
        return redirect()->route('app.challans.show', $number)->with('success', "Challan {$number} marked as delivered.");
    }

    public function convert(string $number)
    {
        $cid = CurrentCompany::id();
        $challan = DeliveryChallan::with('lines')->where('company_id', $cid)->where('number', $number)->firstOrFail();
        if ($challan->status === 'Invoiced' && $challan->invoice) {
            return redirect()->route('app.sales.show', $challan->invoice->number)->with('error', "Challan {$number} was already converted to invoice {$challan->invoice->number}.");
        }
        $totals = DocumentCalculator::compute($this->plainRows($challan->lines), $challan->tax_mode, $cid);
        $invNumber = DocumentCalculator::nextNumber(Invoice::class, 'INV', $cid);
        $invoice = Invoice::create([
            'company_id' => $cid, 'contact_id' => $challan->contact_id, 'number' => $invNumber,
            'date' => now()->toDateString(), 'due_date' => now()->toDateString(),
            'tax_mode' => $challan->tax_mode, 'notes' => $challan->notes, 'challan_type' => $challan->challan_type,
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => $this->headerTaxId($totals), 'vat_rate' => $this->headerTaxRate($totals),
            'status' => 'Draft',
        ]);
        $invoice->lines()->createMany($totals['lines']);
        Poster::invoice($invoice);
        $challan->update(['status' => 'Invoiced', 'invoice_id' => $invoice->id]);
        return redirect()->route('app.sales.show', $invNumber)->with('success', "Challan {$number} converted to invoice {$invNumber} (draft).");
    }

    public function pdf(string $number)
    {
        $cid = CurrentCompany::id();
        $challan = DeliveryChallan::with(['contact', 'lines.tax', 'lines.item'])->where('company_id', $cid)->where('number', $number)->firstOrFail();
        $company = Company::find($cid);
        return Pdf::loadView('app.challans.pdf', ['challan' => $challan, 'company' => $company])
            ->setPaper('a4')->download("mizan-{$number}.pdf");
    }

    public function destroy(string $number)
    {
        $challan = $this->find($number);
        $challan->delete();
        return redirect()->route('app.challans.index')->with('success', "Challan {$number} deleted.");
    }

    private function find(string $number): DeliveryChallan
    {
        return DeliveryChallan::where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
    }

    private function validateChallan(Request $request): array
    {
        return $request->validate([
            'contact_id' => 'required|exists:contacts,id',
            'date' => 'required|date',
            'reference' => 'nullable|string|max:100',
            'tax_mode' => 'required|in:exclusive,inclusive',
            'notes' => 'nullable|string|max:1000', 'challan_type' => 'nullable|string|max:60', 'terms_conditions' => 'nullable|string|max:2000',
        ]);
    }

    private function taxSummary(DeliveryChallan $challan): array
    {
        $summary = [];
        foreach ($challan->lines as $line) {
            $key = (string) (float) $line->tax_rate;
            $summary[$key] ??= ['rate' => (float) $line->tax_rate, 'name' => $line->tax->name ?? 'No tax', 'taxable' => 0.0, 'tax' => 0.0];
            $summary[$key]['taxable'] += (float) $line->net_amount;
            $summary[$key]['tax'] += (float) $line->tax_amount;
        }
        return array_values($summary);
    }
}
