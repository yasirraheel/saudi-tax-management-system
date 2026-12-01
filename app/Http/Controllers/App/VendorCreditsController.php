<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Contact;
use App\Models\Item;
use App\Models\Tax;
use App\Models\VendorCredit;
use App\Models\VendorCreditApplication;
use App\Support\CurrentCompany;
use App\Support\Poster;
use App\Support\DocumentCalculator;
use Illuminate\Http\Request;

class VendorCreditsController extends Controller
{
    public const REASONS = CreditNotesController::REASONS;

    public function index()
    {
        $credits = VendorCredit::with(['contact', 'bill'])->where('company_id', CurrentCompany::id())
            ->orderByDesc('date')->orderByDesc('id')->get();
        return view('app.vendor-credits.index', [
            'credits' => $credits,
            'stats' => [
                'count' => $credits->count(),
                'total' => $credits->sum('gross'),
                'open' => $credits->sum(fn ($n) => $n->balance()),
            ],
        ]);
    }

    public function create(Request $request)
    {
        $cid = CurrentCompany::id();
        $bill = null;
        $prefill = [];
        if ($request->filled('bill')) {
            $bill = Bill::with('lines')->where('company_id', $cid)->where('number', $request->input('bill'))->first();
            if ($bill) {
                $prefill = $bill->lines->map(fn ($l) => [
                    'item_id' => $l->item_id, 'description' => $l->description, 'quantity' => (float) $l->quantity,
                    'rate' => (float) $l->rate, 'discount_pct' => (float) $l->discount_pct, 'tax_id' => $l->tax_id,
                ])->all();
            }
        }
        return view('app.vendor-credits.create', [
            'bill' => $bill, 'prefill' => $prefill,
            'contacts' => Contact::where('company_id', $cid)->whereIn('type', ['Supplier', 'Both'])->get(),
            'openBills' => Bill::with('contact')->where('company_id', $cid)->where('status', '!=', 'Draft')->get()->filter(fn ($b) => $b->balanceDue() > 0)->values(),
            'taxes' => Tax::where('company_id', $cid)->where('is_active', true)->orderByDesc('is_default')->get(),
            'items' => Item::where('company_id', $cid)->where('is_active', true)->orderBy('name')->get(),
            'reasons' => self::REASONS,
        ]);
    }

    public function store(Request $request)
    {
        $cid = CurrentCompany::id();
        $rows = collect($request->input('lines', []))->filter(fn ($row) => ! empty($row['item_id']) || trim((string) ($row['description'] ?? '')) !== '' || (float) ($row['rate'] ?? 0) > 0)->values()->all();
        if ($rows === []) {
            return back()->withInput()->with('error', 'Add at least one line with a description or an item.');
        }
        $data = $request->validate([
            'contact_id' => 'required|exists:contacts,id',
            'bill_id' => 'nullable|exists:bills,id',
            'date' => 'required|date',
            'reason' => 'nullable|string|max:120',
            'tax_mode' => 'required|in:exclusive,inclusive',
            'notes' => 'nullable|string|max:1000', 'subject' => 'nullable|string|max:250', 'terms_conditions' => 'nullable|string|max:2000',
        ]);
        $totals = DocumentCalculator::compute($rows, $data['tax_mode'], $cid);
        $number = DocumentCalculator::nextNumber(VendorCredit::class, 'VC', $cid);
        $credit = VendorCredit::create([
            'company_id' => $cid, 'contact_id' => $data['contact_id'], 'bill_id' => $data['bill_id'] ?? null,
            'number' => $number, 'date' => $data['date'], 'reason' => $data['reason'] ?? null, 'notes' => $data['notes'] ?? null, 'subject' => $data['subject'] ?? null, 'terms_conditions' => $data['terms_conditions'] ?? null,
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'], 'status' => 'Open',
        ]);
        $credit->lines()->createMany($totals['lines']);
        if (! empty($data['bill_id'])) {
            $bill = Bill::where('company_id', $cid)->find($data['bill_id']);
            if ($bill && (int) $bill->contact_id === (int) $data['contact_id']) {
                $this->applyToBill($credit, $bill, min($bill->balanceDue(), $credit->balance()));
            }
        }
        Poster::vendorCredit($credit);
        return redirect()->route('app.vendor-credits.show', $number)->with('success', "Vendor credit {$number} created.");
    }

    public function show(string $number)
    {
        $cid = CurrentCompany::id();
        $credit = VendorCredit::with(['contact', 'bill', 'lines.tax', 'lines.item', 'applications.bill'])
            ->where('company_id', $cid)->where('number', $number)->firstOrFail();
        $openBills = Bill::with('contact')->where('company_id', $cid)->where('contact_id', $credit->contact_id)
            ->where('status', '!=', 'Draft')->get()->filter(fn ($b) => $b->balanceDue() > 0)->values();
        return view('app.vendor-credits.show', ['credit' => $credit, 'openBills' => $openBills]);
    }

    public function apply(Request $request, string $number)
    {
        $cid = CurrentCompany::id();
        $credit = VendorCredit::where('company_id', $cid)->where('number', $number)->firstOrFail();
        $data = $request->validate([
            'bill_id' => 'required|exists:bills,id',
            'amount' => 'required|numeric|min:0.01',
        ]);
        $bill = Bill::where('company_id', $cid)->where('contact_id', $credit->contact_id)->findOrFail($data['bill_id']);
        $max = min($credit->balance(), $bill->balanceDue());
        if ((float) $data['amount'] > $max) {
            return back()->with('error', 'You can apply at most SAR '.number_format($max, 2).' here.');
        }
        $this->applyToBill($credit, $bill, (float) $data['amount']);
        return redirect()->route('app.vendor-credits.show', $number)->with('success', 'Credit applied to '.$bill->number.'.');
    }

    public function destroy(string $number)
    {
        $credit = VendorCredit::with('applications.bill')->where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        Poster::unpost('vendor_credit', $credit->id);
        foreach ($credit->applications as $app) {
            $app->bill->decrement('credit_applied', $app->amount);
            $app->bill->refresh();
            $app->bill->refreshStatus();
        }
        $credit->delete();
        return redirect()->route('app.vendor-credits.index')->with('success', "Vendor credit {$number} deleted. Its applications were reversed.");
    }

    private function applyToBill(VendorCredit $credit, Bill $bill, float $amount): void
    {
        if ($amount <= 0) {
            return;
        }
        VendorCreditApplication::create([
            'company_id' => $credit->company_id, 'vendor_credit_id' => $credit->id, 'bill_id' => $bill->id, 'amount' => $amount,
        ]);
        $bill->increment('credit_applied', $amount);
        $credit->increment('applied_amount', $amount);
        $credit->refresh();
        $credit->update(['status' => $credit->balance() <= 0 ? 'Closed' : 'Open']);
        $bill->refresh();
        $bill->refreshStatus();
    }
}
