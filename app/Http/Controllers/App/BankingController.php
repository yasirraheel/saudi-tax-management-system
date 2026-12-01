<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Support\CurrentCompany;

class BankingController extends Controller
{
    public function index()
    {
        $account = BankAccount::with('transactions')->where('company_id', CurrentCompany::id())->first();
        $lines = collect();
        $unmatched = 0;
        if ($account) {
            $lines = $account->transactions->sortByDesc('date')->map(fn ($t) => [
                'date' => $t->date, 'description' => $t->description, 'amount' => $t->amount, 'matched' => $t->matched_ref,
            ])->values();
            $unmatched = $account->transactions->whereNull('matched_ref')->count();
        }
        return view('app.banking.index', ['lines' => $lines, 'account' => $account, 'unmatched' => $unmatched]);
    }
}
