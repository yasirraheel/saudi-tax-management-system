<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Support\DemoData;
use Illuminate\Http\Request;

class SalesController extends Controller
{
    public function index() { return view('app.sales.index', ['invoices' => DemoData::invoices()]); }
    public function create() { return view('app.sales.create', ['contacts' => DemoData::contacts()]); }
    public function store(Request $request) { return redirect()->route('app.sales.index')->with('success', 'Invoice INV-2088 saved as draft.'); }
    public function edit(string $number) { return view('app.sales.edit', ['invoice' => DemoData::invoices()[0], 'contacts' => DemoData::contacts()]); }
    public function update(Request $request, string $number) { return redirect()->route('app.sales.index')->with('success', 'Invoice updated successfully.'); }
}
