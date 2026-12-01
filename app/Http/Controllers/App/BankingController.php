<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Support\DemoData;

class BankingController extends Controller
{
    public function index() { return view('app.banking.index', ['lines' => DemoData::bankLines()]); }
}
