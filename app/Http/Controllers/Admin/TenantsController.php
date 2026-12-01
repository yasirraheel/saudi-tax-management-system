<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\DemoData;
use Illuminate\Http\Request;

class TenantsController extends Controller
{
    public function index() { return view('admin.tenants.index', ['tenants' => DemoData::tenants()]); }
    public function create() { return view('admin.tenants.create', ['plans' => DemoData::plans()]); }
    public function store(Request $request) { return redirect()->route('admin.tenants.index')->with('success', 'Tenant created successfully.'); }
}
