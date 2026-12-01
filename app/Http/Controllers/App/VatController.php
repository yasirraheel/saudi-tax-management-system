<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Invoice;
use App\Models\Tax;
use App\Models\VatReturn;
use App\Support\CurrentCompany;

class VatController extends Controller
{
    public function index()
    {
        $cid = CurrentCompany::id();
        $vat = VatReturn::where('company_id', $cid)->latest('id')->first();
        $byCat = function ($model, $cat) use ($cid) {
            return $model::where('company_id', $cid)
                ->whereHas('tax', fn ($q) => $q->where('category', $cat));
        };
        $salesNet = $byCat(Invoice::class, 'standard')->sum('net');
        $salesVat = $byCat(Invoice::class, 'standard')->sum('vat_amount');
        $zeroNet = $byCat(Invoice::class, 'zero')->sum('net');
        $exemptNet = $byCat(Invoice::class, 'exempt')->sum('net');
        // Documents saved before taxes existed fall back to their stored rate.
        $legacy = Invoice::where('company_id', $cid)->whereNull('tax_id');
        $salesNet += (clone $legacy)->where('vat_rate', '>', 0)->sum('net');
        $salesVat += (clone $legacy)->where('vat_rate', '>', 0)->sum('vat_amount');
        $zeroNet += (clone $legacy)->where('vat_rate', 0)->sum('net');
        $purchNet = $byCat(Bill::class, 'standard')->sum('net');
        $purchVat = $byCat(Bill::class, 'standard')->sum('vat_amount');
        $legacyB = Bill::where('company_id', $cid)->whereNull('tax_id');
        $purchNet += (clone $legacyB)->where('vat_rate', '>', 0)->sum('net');
        $purchVat += (clone $legacyB)->where('vat_rate', '>', 0)->sum('vat_amount');

        $documents = collect()
            ->merge(Invoice::with('tax')->where('company_id', $cid)->get()->map(fn ($i) => ['type' => 'Sales invoice', 'number' => $i->number, 'date' => $i->date, 'tax' => $i->tax->name ?? 'VAT '.rtrim(rtrim(number_format($i->vat_rate, 2), '0'), '.').'%', 'net' => $i->net, 'vat' => $i->vat_amount]))
            ->merge(Bill::with('tax')->where('company_id', $cid)->get()->map(fn ($b) => ['type' => 'Purchase bill', 'number' => $b->number, 'date' => $b->date, 'tax' => $b->tax->name ?? 'VAT '.rtrim(rtrim(number_format($b->vat_rate, 2), '0'), '.').'%', 'net' => $b->net, 'vat' => -$b->vat_amount]))
            ->sortByDesc('date')->values();

        return view('app.vat.index', [
            'vat' => $vat, 'salesNet' => $salesNet, 'salesVat' => $salesVat,
            'zeroNet' => $zeroNet, 'exemptNet' => $exemptNet,
            'purchNet' => $purchNet, 'purchVat' => $purchVat,
            'postedCount' => $documents->count(), 'documents' => $documents,
            'taxCount' => Tax::where('company_id', $cid)->where('is_active', true)->count(),
        ]);
    }
}
