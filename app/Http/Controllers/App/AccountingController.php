<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Support\DemoData;

class AccountingController extends Controller
{
    public function index() { return view('app.accounting.index', ['journal' => DemoData::journal()]); }
}
