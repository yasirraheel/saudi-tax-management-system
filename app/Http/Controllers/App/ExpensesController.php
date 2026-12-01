<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Support\DemoData;
use Illuminate\Http\Request;

class ExpensesController extends Controller
{
    public function index() { return view('app.expenses.index', ['expenses' => DemoData::expenses()]); }
    public function create() { return view('app.expenses.create', ['contacts' => DemoData::contacts()]); }
    public function store(Request $request) { return redirect()->route('app.expenses.index')->with('success', 'Expense EXP-1043 saved.'); }
}
