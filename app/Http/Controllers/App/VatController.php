<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Invoice;
use App\Models\VatReturn;
use App\Support\CurrentCompany;

class VatController extends Controller
{
    public function index()
    {
        $cid = CurrentCompany::id();
        $vat = VatReturn::where('company_id', $cid)->latest('id')->first();
        $salesNet = Invoice::where('company_id', $cid)->where('vat_rate', 15)->sum('net');
        $salesVat = Invoice::where('company_id', $cid)->where('vat_rate', 15)->sum('vat_amount');
        $purchNet = Bill::where('company_id', $cid)->where('vat_rate', 15)->sum('net');
        $purchVat = Bill::where('company_id', $cid)->where('vat_rate', 15)->sum('vat_amount');
        return view('app.vat.index', [
            'vat' => $vat, 'salesNet' => $salesNet, 'salesVat' => $salesVat,
            'purchNet' => $purchNet, 'purchVat' => $purchVat,
            'postedCount' => Invoice::where('company_id', $cid)->count() + Bill::where('company_id', $cid)->count(),
        ]);
    }
}
