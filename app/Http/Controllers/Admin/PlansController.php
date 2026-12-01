<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\DemoData;
use Illuminate\Http\Request;

class PlansController extends Controller
{
    public function index() { return view('admin.plans.index', ['plans' => DemoData::plans()]); }
    public function edit(string $name) { return view('admin.plans.edit', ['plan' => DemoData::plans()[1]]); }
    public function update(Request $request, string $name) { return redirect()->route('admin.plans.index')->with('success', 'Plan updated successfully.'); }
}
