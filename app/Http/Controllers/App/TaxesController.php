<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Tax;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;

class TaxesController extends Controller
{
    public function index()
    {
        $cid = CurrentCompany::id();
        $taxes = Tax::where('company_id', $cid)->orderByDesc('is_default')->orderBy('name')->get()->map(function ($t) use ($cid) {
            $docs = Invoice::where('company_id', $cid)->where('tax_id', $t->id)->count()
                + Bill::where('company_id', $cid)->where('tax_id', $t->id)->count()
                + Expense::where('company_id', $cid)->where('tax_id', $t->id)->count();
            return ['id' => $t->id, 'name' => $t->name, 'rate' => $t->rate, 'category' => $t->category,
                'default' => $t->is_default, 'active' => $t->is_active, 'docs' => $docs];
        });
        return view('app.taxes.index', ['taxes' => $taxes]);
    }

    public function create() { return view('app.taxes.create'); }

    public function store(Request $request)
    {
        $cid = CurrentCompany::id();
        $data = $request->validate([
            'name' => 'required|string|max:60', 'rate' => 'required|numeric|min:0|max:100',
            'category' => 'required|in:standard,zero,exempt', 'is_active' => 'nullable',
        ]);
        if ($request->boolean('is_default')) {
            Tax::where('company_id', $cid)->update(['is_default' => false]);
        }
        Tax::create([
            'company_id' => $cid, 'name' => $data['name'], 'rate' => $data['rate'],
            'category' => $data['category'], 'is_default' => $request->boolean('is_default'),
            'is_active' => $request->boolean('is_active', true),
        ]);
        return redirect()->route('app.taxes.index')->with('success', 'Tax added. It now appears in every VAT treatment dropdown.');
    }

    public function edit(int $id)
    {
        return view('app.taxes.edit', ['tax' => Tax::where('company_id', CurrentCompany::id())->findOrFail($id)]);
    }

    public function update(Request $request, int $id)
    {
        $cid = CurrentCompany::id();
        $tax = Tax::where('company_id', $cid)->findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:60', 'rate' => 'required|numeric|min:0|max:100',
            'category' => 'required|in:standard,zero,exempt',
        ]);
        if ($request->boolean('is_default')) {
            Tax::where('company_id', $cid)->where('id', '!=', $id)->update(['is_default' => false]);
        }
        $tax->update($data + ['is_default' => $request->boolean('is_default'), 'is_active' => $request->boolean('is_active')]);
        return redirect()->route('app.taxes.index')->with('success', 'Tax updated successfully.');
    }

    public function destroy(int $id)
    {
        $tax = Tax::where('company_id', CurrentCompany::id())->findOrFail($id);
        if ($tax->is_default) {
            return redirect()->route('app.taxes.index')->with('error', 'The default tax cannot be deleted. Make another tax the default first.');
        }
        $tax->delete();
        return redirect()->route('app.taxes.index')->with('success', 'Tax deleted.');
    }
}
