<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Invoice;
use App\Models\Tax;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;

class SalesController extends Controller
{
    public function index()
    {
        $cid = CurrentCompany::id();
        $invoices = Invoice::with('contact')->where('company_id', $cid)->orderByDesc('date')->get()->map(fn ($i) => [
            'number' => $i->number, 'contact' => $i->contact->name ?? '', 'date' => $i->date,
            'net' => $i->net, 'vat' => $i->vat_amount, 'gross' => $i->gross, 'status' => $i->status,
        ]);
        $stats = [
            'count' => $invoices->count(),
            'gross' => $invoices->sum('gross'),
            'vat' => $invoices->sum('vat'),
            'drafts' => $invoices->where('status', 'Draft')->count(),
        ];
        return view('app.sales.index', ['invoices' => $invoices, 'stats' => $stats]);
    }

    public function create()
    {
        return view('app.sales.create', ['contacts' => Contact::where('company_id', CurrentCompany::id())->whereIn('type', ['Customer', 'Both'])->get(), 'taxes' => Tax::where('company_id', CurrentCompany::id())->where('is_active', true)->orderByDesc('is_default')->get()]);
    }

    public function store(Request $request)
    {
        $cid = CurrentCompany::id();
        $net = (float) $request->input('net', 0);
        $tax = Tax::where('company_id', $cid)->find($request->input('tax_id')) ?? Tax::where('company_id', $cid)->where('is_default', true)->first();
        $rate = $tax ? (float) $tax->rate : 15;
        $vat = round($net * $rate / 100, 2);
        $number = 'INV-'.(2088 + Invoice::where('company_id', $cid)->count());
        Invoice::create([
            'company_id' => $cid, 'contact_id' => $request->input('contact_id'),
            'number' => $number, 'date' => $request->input('date', now()->toDateString()),
            'net' => $net, 'vat_rate' => $rate, 'tax_id' => $tax?->id, 'vat_amount' => $vat, 'gross' => $net + $vat,
            'status' => 'Draft', 'notes' => $request->input('notes'),
        ]);
        return redirect()->route('app.sales.index')->with('success', "Invoice {$number} saved as draft.");
    }

    public function edit(string $number)
    {
        $invoice = Invoice::with('contact')->where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        return view('app.sales.edit', ['invoice' => $invoice, 'contacts' => Contact::where('company_id', CurrentCompany::id())->get(), 'taxes' => Tax::where('company_id', CurrentCompany::id())->where('is_active', true)->orderByDesc('is_default')->get()]);
    }

    public function update(Request $request, string $number)
    {
        $invoice = Invoice::where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        $net = (float) $request->input('net', $invoice->net);
        $tax = Tax::where('company_id', CurrentCompany::id())->find($request->input('tax_id', $invoice->tax_id)) ?? $invoice->tax;
        $rate = $tax ? (float) $tax->rate : (float) $invoice->vat_rate;
        $vat = round($net * $rate / 100, 2);
        $invoice->update(['net' => $net, 'vat_rate' => $rate, 'tax_id' => $tax?->id, 'vat_amount' => $vat, 'gross' => $net + $vat, 'notes' => $request->input('notes')]);
        return redirect()->route('app.sales.index')->with('success', 'Invoice updated successfully.');
    }
}
