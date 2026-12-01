<?php

namespace App\Http\Controllers\Api;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Chart of accounts, ledgers, manual journals and trial balance over JSON. */
class AccountingController extends ApiController
{
    public function chart(Request $request)
    {
        $cid = $this->cid($request);
        $sums = JournalLine::whereHas('entry', fn ($q) => $q->where('company_id', $cid))
            ->select('account_id', DB::raw('SUM(debit) as d'), DB::raw('SUM(credit) as c'))
            ->groupBy('account_id')->get()->keyBy('account_id');
        $accounts = Account::where('company_id', $cid)->orderBy('type')->orderBy('name')->get();
        return response()->json(['data' => $accounts->map(function ($a) use ($sums) {
            $d = (float) ($sums[$a->id]->d ?? 0);
            $c = (float) ($sums[$a->id]->c ?? 0);
            return ['id' => $a->id, 'name' => $a->name, 'type' => $a->type, 'code' => $a->code,
                'debit' => $d, 'credit' => $c, 'balance' => $d - $c];
        })->all()]);
    }

    public function ledger(Request $request, int $id)
    {
        $cid = $this->cid($request);
        $account = Account::where('company_id', $cid)->findOrFail($id);
        $lines = JournalLine::with('entry')->where('account_id', $id)
            ->whereHas('entry', fn ($q) => $q->where('company_id', $cid))
            ->get()->sortBy(fn ($l) => $l->entry->date.$l->entry->id)->values();
        $running = 0.0;
        $rows = $lines->map(function ($l) use (&$running) {
            $running += (float) $l->debit - (float) $l->credit;
            return ['date' => $l->entry->date?->format('Y-m-d'), 'entry' => $l->entry->number, 'source' => $l->entry->source,
                'description' => $l->entry->description, 'debit' => (float) $l->debit, 'credit' => (float) $l->credit, 'balance' => $running];
        })->all();
        return response()->json(['account' => ['id' => $account->id, 'name' => $account->name, 'type' => $account->type], 'data' => $rows]);
    }

    public function journals(Request $request)
    {
        $entries = JournalEntry::with('lines.account')->where('company_id', $this->cid($request))
            ->orderByDesc('date')->orderByDesc('id')->get();
        return response()->json(['data' => $entries->map(fn ($e) => $this->entryArray($e))->all()]);
    }

    private function entryArray(JournalEntry $e): array
    {
        return ['id' => $e->id, 'number' => $e->number, 'date' => $e->date?->format('Y-m-d'), 'source' => $e->source,
            'description' => $e->description, 'total' => (float) $e->lines->sum('debit'),
            'lines' => $e->lines->map(fn ($l) => ['account_id' => $l->account_id, 'account' => $l->account->name ?? null,
                'debit' => (float) $l->debit, 'credit' => (float) $l->credit, 'memo' => $l->memo])->all()];
    }

    public function storeJournal(Request $request)
    {
        $cid = $this->cid($request);
        $data = $request->validate([
            'date' => 'required|date', 'description' => 'nullable|string|max:200',
            'lines' => 'required|array|min:2', 'lines.*.account_id' => 'required|exists:accounts,id',
            'lines.*.debit' => 'nullable|numeric|min:0', 'lines.*.credit' => 'nullable|numeric|min:0',
        ]);
        $totalDebit = collect($data['lines'])->sum(fn ($l) => (float) ($l['debit'] ?? 0));
        $totalCredit = collect($data['lines'])->sum(fn ($l) => (float) ($l['credit'] ?? 0));
        if (round($totalDebit, 2) !== round($totalCredit, 2) || $totalDebit <= 0) {
            return response()->json(['message' => 'Please ensure that the Debits and Credits are equal. Right now debits are SAR '.number_format($totalDebit, 2).' and credits are SAR '.number_format($totalCredit, 2).'.'], 422);
        }
        $entry = JournalEntry::create([
            'company_id' => $cid, 'number' => \App\Support\DocumentCalculator::nextNumber(JournalEntry::class, 'JV', $cid), 'date' => $data['date'],
            'description' => $data['description'] ?? 'Manual journal', 'source' => 'manual',
        ]);
        foreach ($data['lines'] as $l) {
            $entry->lines()->create(['account_id' => $l['account_id'], 'debit' => (float) ($l['debit'] ?? 0), 'credit' => (float) ($l['credit'] ?? 0)]);
        }
        return response()->json(['data' => $this->entryArray($entry->fresh())], 201);
    }

    public function destroyJournal(Request $request, int $id)
    {
        $entry = JournalEntry::where('company_id', $this->cid($request))->findOrFail($id);
        if ($entry->source !== 'manual') {
            return response()->json(['message' => 'Only manual journals can be deleted here. Posted entries follow their document.'], 422);
        }
        $entry->lines()->delete();
        $entry->delete();
        return response()->json(['message' => 'Journal deleted.']);
    }

    public function trialBalance(Request $request)
    {
        $cid = $this->cid($request);
        $sums = JournalLine::whereHas('entry', fn ($q) => $q->where('company_id', $cid))
            ->select('account_id', DB::raw('SUM(debit) as d'), DB::raw('SUM(credit) as c'))
            ->groupBy('account_id')->get()->keyBy('account_id');
        $rows = [];
        $totalDebit = 0.0;
        $totalCredit = 0.0;
        foreach (Account::where('company_id', $cid)->orderBy('name')->get() as $a) {
            $bal = (float) ($sums[$a->id]->d ?? 0) - (float) ($sums[$a->id]->c ?? 0);
            if (abs($bal) < 0.005) {
                continue;
            }
            $rows[] = ['account' => $a->name, 'type' => $a->type, 'debit' => $bal > 0 ? $bal : 0.0, 'credit' => $bal < 0 ? -$bal : 0.0];
            $totalDebit += $bal > 0 ? $bal : 0;
            $totalCredit += $bal < 0 ? -$bal : 0;
        }
        return response()->json(['data' => $rows, 'total_debit' => $totalDebit, 'total_credit' => $totalCredit, 'in_balance' => abs($totalDebit - $totalCredit) < 0.01]);
    }
}
