<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\JournalEntry;
use App\Support\CurrentCompany;

class AccountingController extends Controller
{
    public function index()
    {
        $journal = JournalEntry::where('company_id', CurrentCompany::id())->orderBy('date')->get()->map(fn ($j) => [
            'date' => $j->date, 'ref' => $j->ref, 'account' => $j->account, 'debit' => $j->debit, 'credit' => $j->credit,
        ]);
        return view('app.accounting.index', [
            'journal' => $journal,
            'totalDebit' => $journal->sum('debit'),
            'totalCredit' => $journal->sum('credit'),
        ]);
    }
}
