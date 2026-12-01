<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Contact;
use App\Models\Tax;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;

class PurchasesController extends Controller
{
    public function index()
    {
        $cid = CurrentCompany::id();
        $bills = Bill::with('contact')->where('company_id', $cid)->orderByDesc('date')->get()->map(fn ($b) => [
            'number' => $b->number, 'contact' => $b->contact->name ?? '', 'date' => $b->date,
            'net' => $b->net, 'vat' => $b->vat_amount, 'gross' => $b->gross, 'status' => $b->status,
        ]);
        $stats = ['count' => $bills->count(), 'gross' => $bills->sum('gross'), 'vat' => $bills->sum('vat'), 'drafts' => $bills->where('status', 'Draft')->count()];
        return view('app.purchases.index', ['bills' => $bills, 'stats' => $stats]);
    }

    public function create()
    {
        return view('app.purchases.create', ['contacts' => Contact::where('company_id', CurrentCompany::id())->whereIn('type', ['Supplier', 'Both'])->get(), 'taxes' => Tax::where('company_id', CurrentCompany::id())->where('is_active', true)->orderByDesc('is_default')->get()]);
    }

    public function store(Request $request)
    {
        $cid = CurrentCompany::id();
        $net = (float) $request->input('net', 0);
        $tax = Tax::where('company_id', $cid)->find($request->input('tax_id')) ?? Tax::where('company_id', $cid)->where('is_default', true)->first();
        $rate = $tax ? (float) $tax->rate : 15;
        $vat = round($net * $rate / 100, 2);
        $number = 'BILL-'.(332 + Bill::where('company_id', $cid)->count());
        Bill::create([
            'company_id' => $cid, 'contact_id' => $request->input('contact_id'),
            'number' => $number, 'date' => $request->input('date', now()->toDateString()),
            'net' => $net, 'vat_rate' => $rate, 'tax_id' => $tax?->id, 'vat_amount' => $vat, 'gross' => $net + $vat,
            'status' => 'Draft', 'notes' => $request->input('notes'),
        ]);
        return redirect()->route('app.purchases.index')->with('success', "Bill {$number} saved as draft.");
    }
}
