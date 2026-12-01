<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\DemoData;

class DashboardController extends Controller
{
    public function index() { return view('admin.dashboard', ['tenants' => DemoData::tenants()]); }
}
