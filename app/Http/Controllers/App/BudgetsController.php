<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Budget;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;

class BudgetsController extends Controller
{
    private function accounts()
    {
        return Account::where('company_id', CurrentCompany::id())
            ->whereIn('type', ['Income', 'Other Income', 'Expense', 'Cost of Goods Sold', 'Other Expense', 'Asset', 'Liability', 'Equity'])
            ->orderBy('type')->orderBy('name')->get();
    }

    public function index()
    {
        $budgets = Budget::where('company_id', CurrentCompany::id())->orderByDesc('fiscal_year')->orderBy('name')->get();
        return view('app.budgets.index', ['budgets' => $budgets]);
    }

    public function create()
    {
        return view('app.budgets.create', ['budget' => null, 'accounts' => $this->accounts()]);
    }

    public function store(Request $request)
    {
        $data = $this->validateBudget($request);
        $budget = Budget::create($data + ['company_id' => CurrentCompany::id(), 'amounts' => $this->amountsFrom($request)]);
        return redirect()->route('app.budgets.show', $budget->id)->with('ok', 'Budget created.');
    }

    public function show(int $id)
    {
        $budget = Budget::where('company_id', CurrentCompany::id())->findOrFail($id);
        return view('app.budgets.show', ['budget' => $budget, 'accounts' => $this->accounts()]);
    }

    public function edit(int $id)
    {
        $budget = Budget::where('company_id', CurrentCompany::id())->findOrFail($id);
        return view('app.budgets.edit', ['budget' => $budget, 'accounts' => $this->accounts()]);
    }

    public function update(Request $request, int $id)
    {
        $budget = Budget::where('company_id', CurrentCompany::id())->findOrFail($id);
        $budget->update($this->validateBudget($request) + ['amounts' => $this->amountsFrom($request)]);
        return redirect()->route('app.budgets.show', $budget->id)->with('ok', 'Budget updated.');
    }

    public function destroy(int $id)
    {
        Budget::where('company_id', CurrentCompany::id())->findOrFail($id)->delete();
        return redirect()->route('app.budgets.index')->with('ok', 'Budget deleted.');
    }

    private function validateBudget(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'fiscal_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'period' => ['required', 'in:'.implode(',', Budget::PERIODS)],
        ]);
    }

    private function amountsFrom(Request $request): array
    {
        $amounts = [];
        foreach ((array) $request->input('amounts', []) as $accountId => $months) {
            $row = [];
            $any = false;
            foreach (range(0, 11) as $i) {
                $v = isset($months[$i]) && $months[$i] !== '' ? (float) $months[$i] : 0.0;
                $row[$i] = $v;
                if ($v != 0) {
                    $any = true;
                }
            }
            if ($any) {
                $amounts[(int) $accountId] = $row;
            }
        }
        return $amounts;
    }
}
