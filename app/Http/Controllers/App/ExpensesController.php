<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Tax;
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
        return view('app.expenses.create', ['taxes' => Tax::where('company_id', CurrentCompany::id())->where('is_active', true)->orderByDesc('is_default')->get()]);
    }

    public function store(Request $request)
    {
        $cid = CurrentCompany::id();
        $gross = (float) $request->input('gross', 0);
        $tax = Tax::where('company_id', $cid)->find($request->input('tax_id'));
        $rate = $tax ? (float) $tax->rate : 0;
        $net = $rate > 0 ? round($gross / (1 + $rate / 100), 2) : $gross;
        $number = 'EXP-'.(1043 + Expense::where('company_id', $cid)->count());
        $expense = Expense::create([
            'company_id' => $cid, 'number' => $number, 'paid_to' => $request->input('contact', 'Unknown'),
            'date' => $request->input('date', now()->toDateString()), 'category' => $request->input('category', 'Other'),
            'net' => $net, 'vat_amount' => $gross - $net, 'tax_id' => $tax?->id, 'gross' => $gross, 'status' => 'Posted',
        ]);
        \App\Support\Poster::expense($expense);
        return redirect()->route('app.expenses.index')->with('success', "Expense {$number} saved.");
    }

    public function destroy(string $number)
    {
        $expense = \App\Models\Expense::where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        \App\Support\Poster::unpost('expense', $expense->id);
        $expense->delete();
        return redirect()->route('app.expenses.index')->with('success', "Expense {$number} deleted.");
    }

    public function markChecked(string $number)
    {
        $expense = Expense::where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        if ($expense->status === 'VAT check') {
            $expense->update(['status' => 'Posted']);
        }
        return redirect()->route('app.expenses.index')->with('success', "Expense {$number} checked and posted. The sidebar counter has been updated.");
    }
}
