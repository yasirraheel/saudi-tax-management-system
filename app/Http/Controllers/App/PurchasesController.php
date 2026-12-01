<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Contact;
use App\Models\Item;
use App\Models\Tax;
use App\Support\CurrentCompany;
use App\Support\Locks;
use App\Support\Poster;
use App\Support\DocumentCalculator;
use Illuminate\Http\Request;

class PurchasesController extends Controller
{
    public function index()
    {
        $cid = CurrentCompany::id();
        $bills = Bill::with('contact')->where('company_id', $cid)->orderByDesc('date')->get()->map(fn ($b) => [
            'number' => $b->number, 'contact' => $b->contact->name ?? '', 'date' => $b->date,
            'due_date' => $b->due_date, 'net' => $b->net, 'vat' => $b->vat_amount, 'gross' => $b->gross,
            'status' => $b->status, 'balance' => $b->balanceDue(),
        ]);
        $stats = [
            'count' => $bills->count(), 'gross' => $bills->sum('gross'), 'vat' => $bills->sum('vat'),
            'balance' => $bills->sum('balance'),
            'drafts' => $bills->where('status', 'Draft')->count(),
        ];
        return view('app.purchases.index', ['bills' => $bills, 'stats' => $stats]);
    }

    public function create()
    {
        $cid = CurrentCompany::id();
        return view('app.purchases.create', [
            'contacts' => Contact::where('company_id', $cid)->whereIn('type', ['Supplier', 'Both'])->get(),
            'taxes' => $this->taxes($cid),
            'items' => $this->items($cid),
        ]);
    }

    public function store(Request $request)
    {
        $cid = CurrentCompany::id();
        if (Locks::blocked('Purchases', $request->input('date'))) {
            return back()->withInput()->with('error', Locks::message('Purchases'));
        }
        $rows = $this->lineRows($request);
        if ($rows === null) {
            return back()->withInput()->with('error', 'Add at least one line with a description or an item.');
        }
        $data = $this->validateBill($request);
        $totals = $this->totals($rows, $data, $cid);
        $number = DocumentCalculator::nextNumber(Bill::class, 'BILL', $cid);
        $bill = Bill::create([
            'company_id' => $cid, 'contact_id' => $data['contact_id'], 'number' => $number,
            'date' => $data['date'], 'due_date' => $data['due_date'] ?? $data['date'],
            'tax_mode' => $data['tax_mode'], 'notes' => $data['notes'] ?? null, 'order_number' => $data['order_number'] ?? null, 'permit_number' => $data['permit_number'] ?? null, 'subject' => $data['subject'] ?? null, 'terms_conditions' => $data['terms_conditions'] ?? null,
            'discount_level' => $data['discount_level'], 'discount_pct' => $data['discount_pct'] ?? 0,
            'discount_amount' => $totals['discount_amount'], 'discount_after_tax' => ! empty($data['discount_after_tax']),
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => $this->headerTaxId($totals), 'vat_rate' => $this->headerTaxRate($totals),
            'status' => $request->input('action') === 'open' ? 'Open' : 'Draft',
        ]);
        $bill->lines()->createMany($totals['lines']);
        Poster::bill($bill);
        $msg = $bill->status === 'Open' ? "Bill {$number} saved as open." : "Bill {$number} saved as draft.";
        return redirect()->route('app.purchases.show', $number)->with('success', $msg);
    }

    public function show(string $number)
    {
        $bill = Bill::with(['contact', 'lines.tax', 'lines.item', 'payments.contact', 'payments.bankAccount', 'creditApplications.vendorCredit'])
            ->where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        $unusedPayments = $bill->contact_id
            ? \App\Models\Payment::where('company_id', $bill->company_id)->where('contact_id', $bill->contact_id)->where('type', 'made')->orderByDesc('date')->get()->filter(fn ($p) => $p->unused() > 0)->values()
            : collect();
        $summary = [];
        foreach ($bill->lines as $line) {
            $key = (string) (float) $line->tax_rate;
            $summary[$key] ??= ['rate' => (float) $line->tax_rate, 'name' => $line->tax->name ?? 'No tax', 'taxable' => 0.0, 'tax' => 0.0];
            $summary[$key]['taxable'] += (float) $line->net_amount;
            $summary[$key]['tax'] += (float) $line->tax_amount;
        }
        return view('app.purchases.show', ['bill' => $bill, 'taxSummary' => array_values($summary), 'unusedPayments' => $unusedPayments]);
    }

    public function edit(string $number)
    {
        $cid = CurrentCompany::id();
        $bill = Bill::with('lines')->where('company_id', $cid)->where('number', $number)->firstOrFail();
        if ((float) $bill->amount_paid > 0 || (float) $bill->credit_applied > 0) {
            return redirect()->route('app.purchases.show', $number)->with('error', 'This bill has payments or credits applied, so it cannot be edited. Delete those first.');
        }
        return view('app.purchases.edit', [
            'bill' => $bill,
            'contacts' => Contact::where('company_id', $cid)->whereIn('type', ['Supplier', 'Both'])->get(),
            'taxes' => $this->taxes($cid),
            'items' => $this->items($cid),
        ]);
    }

    public function update(Request $request, string $number)
    {
        $cid = CurrentCompany::id();
        $bill = Bill::where('company_id', $cid)->where('number', $number)->firstOrFail();
        if (Locks::blocked('Purchases', $bill->date)) {
            return redirect()->route('app.purchases.show', $number)->with('error', Locks::message('Purchases'));
        }
        if ((float) $bill->amount_paid > 0 || (float) $bill->credit_applied > 0) {
            return redirect()->route('app.purchases.show', $number)->with('error', 'This bill has payments or credits applied, so it cannot be edited. Delete those first.');
        }
        $rows = $this->lineRows($request);
        if ($rows === null) {
            return back()->withInput()->with('error', 'Add at least one line with a description or an item.');
        }
        $data = $this->validateBill($request);
        $totals = $this->totals($rows, $data, $cid);
        $bill->update([
            'contact_id' => $data['contact_id'], 'date' => $data['date'], 'due_date' => $data['due_date'] ?? $data['date'],
            'tax_mode' => $data['tax_mode'], 'notes' => $data['notes'] ?? null, 'order_number' => $data['order_number'] ?? null, 'permit_number' => $data['permit_number'] ?? null, 'subject' => $data['subject'] ?? null, 'terms_conditions' => $data['terms_conditions'] ?? null,
            'discount_level' => $data['discount_level'], 'discount_pct' => $data['discount_pct'] ?? 0,
            'discount_amount' => $totals['discount_amount'], 'discount_after_tax' => ! empty($data['discount_after_tax']),
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => $this->headerTaxId($totals), 'vat_rate' => $this->headerTaxRate($totals),
        ]);
        $bill->lines()->delete();
        $bill->lines()->createMany($totals['lines']);
        $bill->refreshStatus();
        Poster::bill($bill->fresh());
        return redirect()->route('app.purchases.show', $number)->with('success', 'Bill updated successfully.');
    }

    public function markOpen(string $number)
    {
        $bill = Bill::where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        if ($bill->status === 'Draft') {
            $bill->update(['status' => 'Open']);
            Poster::bill($bill->fresh());
        }
        return redirect()->route('app.purchases.show', $number)->with('success', "Bill {$number} marked as open.");
    }

    public function destroy(string $number)
    {
        $bill = Bill::where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        if (Locks::blocked('Purchases', $bill->date)) {
            return redirect()->route('app.purchases.show', $number)->with('error', Locks::message('Purchases'));
        }
        Poster::unpost('bill', $bill->id);
        $bill->delete();
        return redirect()->route('app.purchases.index')->with('success', "Bill {$number} deleted.");
    }

    private function validateBill(Request $request): array
    {
        return $request->validate([
            'contact_id' => 'required|exists:contacts,id',
            'date' => 'required|date',
            'due_date' => 'nullable|date',
            'tax_mode' => 'required|in:exclusive,inclusive',
            'discount_level' => 'required|in:line,transaction',
            'discount_pct' => 'nullable|numeric|min:0|max:100',
            'discount_after_tax' => 'nullable|boolean',
            'notes' => 'nullable|string|max:1000', 'order_number' => 'nullable|string|max:60', 'permit_number' => 'nullable|string|max:60', 'subject' => 'nullable|string|max:255', 'terms_conditions' => 'nullable|string|max:2000',
        ]);
    }

    private function totals(array $rows, array $data, int $cid): array
    {
        $totals = DocumentCalculator::compute($rows, $data['tax_mode'], $cid);
        if (($data['discount_level'] ?? 'line') === 'transaction' && (float) ($data['discount_pct'] ?? 0) > 0) {
            $adjusted = DocumentCalculator::applyTransactionDiscount($totals, (float) $data['discount_pct'], ! empty($data['discount_after_tax']));
            $totals = array_merge($totals, $adjusted);
        } else {
            $totals['discount_amount'] = 0.0;
        }
        return $totals;
    }

    private function taxes(int $cid)
    {
        return Tax::where('company_id', $cid)->where('is_active', true)->orderByDesc('is_default')->get();
    }

    private function items(int $cid)
    {
        return Item::where('company_id', $cid)->where('is_active', true)->orderBy('name')->get();
    }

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
