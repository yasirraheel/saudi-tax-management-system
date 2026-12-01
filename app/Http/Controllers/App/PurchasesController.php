<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Support\DemoData;
use Illuminate\Http\Request;

class PurchasesController extends Controller
{
    public function index() { return view('app.purchases.index', ['bills' => DemoData::bills()]); }
    public function create() { return view('app.purchases.create', ['contacts' => DemoData::contacts()]); }
    public function store(Request $request) { return redirect()->route('app.purchases.index')->with('success', 'Bill BILL-332 saved as draft.'); }
}
