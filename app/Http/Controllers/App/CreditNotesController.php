<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\CreditApplication;
use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\Tax;
use App\Support\CurrentCompany;
use App\Support\Poster;
use App\Support\DocumentCalculator;
use App\Support\Fatoora\FatooraService;
use Illuminate\Http\Request;

class CreditNotesController extends Controller
{
    public const REASONS = [
        'Cancellation of supplies either wholly or partially',
        'Changes to VAT due',
        'Changes to the value of supply',
        'Goods or services refund',
        "Changes to seller's or buyer's information",
        'Others',
    ];

    public function index()
    {
        $notes = CreditNote::with(['contact', 'invoice'])->where('company_id', CurrentCompany::id())
            ->orderByDesc('date')->orderByDesc('id')->get();
        return view('app.credit-notes.index', [
            'notes' => $notes,
            'stats' => [
                'count' => $notes->count(),
                'total' => $notes->sum('gross'),
                'open' => $notes->sum(fn ($n) => $n->balance()),
            ],
        ]);
    }

    public function create(Request $request)
    {
        $cid = CurrentCompany::id();
        $invoice = null;
        $prefill = [];
        if ($request->filled('invoice')) {
            $invoice = Invoice::with('lines')->where('company_id', $cid)->where('number', $request->input('invoice'))->first();
            if ($invoice) {
                $prefill = $invoice->lines->map(fn ($l) => [
                    'item_id' => $l->item_id, 'description' => $l->description, 'quantity' => (float) $l->quantity,
                    'rate' => (float) $l->rate, 'discount_pct' => (float) $l->discount_pct, 'tax_id' => $l->tax_id,
                ])->all();
            }
        }
        return view('app.credit-notes.create', [
            'invoice' => $invoice, 'prefill' => $prefill,
            'contacts' => Contact::where('company_id', $cid)->whereIn('type', ['Customer', 'Both'])->get(),
            'openInvoices' => Invoice::with('contact')->where('company_id', $cid)->where('status', '!=', 'Draft')->get()->filter(fn ($i) => $i->balanceDue() > 0)->values(),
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
            'invoice_id' => 'nullable|exists:invoices,id',
            'date' => 'required|date',
            'reason' => 'nullable|string|max:120',
            'transaction_type' => 'nullable|in:standard,nominal,export,summary',
            'tax_mode' => 'required|in:exclusive,inclusive',
            'notes' => 'nullable|string|max:1000', 'subject' => 'nullable|string|max:255', 'terms_conditions' => 'nullable|string|max:2000',
        ]);
        $totals = DocumentCalculator::compute($rows, $data['tax_mode'], $cid);
        $number = DocumentCalculator::nextNumber(CreditNote::class, 'CN', $cid);
        $note = CreditNote::create([
            'company_id' => $cid, 'contact_id' => $data['contact_id'], 'invoice_id' => $data['invoice_id'] ?? null,
            'number' => $number, 'date' => $data['date'], 'reason' => $data['reason'] ?? null, 'notes' => $data['notes'] ?? null, 'subject' => $data['subject'] ?? null, 'terms_conditions' => $data['terms_conditions'] ?? null,
            'transaction_type' => $data['transaction_type'] ?? 'standard',
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'], 'status' => 'Open',
        ]);
        $note->lines()->createMany($totals['lines']);
        if (! empty($data['invoice_id'])) {
            $invoice = Invoice::where('company_id', $cid)->find($data['invoice_id']);
            if ($invoice && (int) $invoice->contact_id === (int) $data['contact_id']) {
                $this->applyToInvoice($note, $invoice, min($invoice->balanceDue(), $note->balance()));
            }
        }
        Poster::creditNote($note);
        FatooraService::finalizeCreditNote($note);
        return redirect()->route('app.credit-notes.show', $number)->with('success', "Credit note {$number} created.");
    }

    public function show(string $number)
    {
        $cid = CurrentCompany::id();
        $note = CreditNote::with(['contact', 'invoice', 'lines.tax', 'lines.item', 'applications.invoice'])
            ->where('company_id', $cid)->where('number', $number)->firstOrFail();
        FatooraService::finalizeCreditNote($note);
        $note->refresh();
        $openInvoices = Invoice::with('contact')->where('company_id', $cid)->where('contact_id', $note->contact_id)
            ->where('status', '!=', 'Draft')->get()->filter(fn ($i) => $i->balanceDue() > 0)->values();
        return view('app.credit-notes.show', ['note' => $note, 'openInvoices' => $openInvoices]);
    }

    public function apply(Request $request, string $number)
    {
        $cid = CurrentCompany::id();
        $note = CreditNote::where('company_id', $cid)->where('number', $number)->firstOrFail();
        $data = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'amount' => 'required|numeric|min:0.01',
        ]);
        $invoice = Invoice::where('company_id', $cid)->where('contact_id', $note->contact_id)->findOrFail($data['invoice_id']);
        $max = min($note->balance(), $invoice->balanceDue());
        if ((float) $data['amount'] > $max) {
            return back()->with('error', 'You can apply at most SAR '.number_format($max, 2).' here.');
        }
        $this->applyToInvoice($note, $invoice, (float) $data['amount']);
        return redirect()->route('app.credit-notes.show', $number)->with('success', 'Credit applied to '.$invoice->number.'.');
    }

    public function destroy(string $number)
    {
        $note = CreditNote::with('applications.invoice')->where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        if ($note->fatoora_uuid) {
            return redirect()->route('app.credit-notes.show', $number)->with('error', 'This credit note is already issued for Fatoora (UUID '.$note->fatoora_uuid.'), so it cannot be deleted.');
        }
        Poster::unpost('credit_note', $note->id);
        foreach ($note->applications as $app) {
            $app->invoice->decrement('credit_applied', $app->amount);
            $app->invoice->refresh();
            $app->invoice->refreshStatus();
        }
        $note->delete();
        return redirect()->route('app.credit-notes.index')->with('success', "Credit note {$number} deleted. Its applications were reversed.");
    }

    private function applyToInvoice(CreditNote $note, Invoice $invoice, float $amount): void
    {
        if ($amount <= 0) {
            return;
        }
        CreditApplication::create([
            'company_id' => $note->company_id, 'credit_note_id' => $note->id, 'invoice_id' => $invoice->id, 'amount' => $amount,
        ]);
        $invoice->increment('credit_applied', $amount);
        $note->increment('applied_amount', $amount);
        $note->refresh();
        $note->update(['status' => $note->balance() <= 0 ? 'Closed' : 'Open']);
        $invoice->refresh();
        $invoice->refreshStatus();
    }
}
