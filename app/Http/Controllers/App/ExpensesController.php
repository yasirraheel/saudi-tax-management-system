<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;

class ExpensesController extends Controller
{
    public function index()
    {
        $cid = CurrentCompany::id();
        $expenses = Expense::where('company_id', $cid)->orderByDesc('date')->get()->map(fn ($e) => [
            'number' => $e->number, 'contact' => $e->paid_to, 'date' => $e->date,
            'category' => $e->category, 'net' => $e->net, 'vat' => $e->vat_amount, 'gross' => $e->gross, 'status' => $e->status,
        ]);
        $stats = ['count' => $expenses->count(), 'gross' => $expenses->sum('gross'), 'vat' => $expenses->sum('vat'), 'checks' => $expenses->where('status', 'VAT check')->count()];
        return view('app.expenses.index', ['expenses' => $expenses, 'stats' => $stats]);
    }

    public function create()
    {
        return view('app.expenses.create');
    }

    public function store(Request $request)
    {
        $cid = CurrentCompany::id();
        $gross = (float) $request->input('gross', 0);
        $rate = (float) $request->input('vat_rate', 0);
        $net = $rate > 0 ? round($gross / (1 + $rate / 100), 2) : $gross;
        $number = 'EXP-'.(1043 + Expense::where('company_id', $cid)->count());
        Expense::create([
            'company_id' => $cid, 'number' => $number, 'paid_to' => $request->input('contact', 'Unknown'),
            'date' => $request->input('date', now()->toDateString()), 'category' => $request->input('category', 'Other'),
            'net' => $net, 'vat_amount' => $gross - $net, 'gross' => $gross, 'status' => 'Posted',
        ]);
        return redirect()->route('app.expenses.index')->with('success', "Expense {$number} saved.");
    }
}
