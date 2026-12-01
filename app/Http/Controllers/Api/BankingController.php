<?php

namespace App\Http\Controllers\Api;

use App\Models\BankAccount;
use App\Models\BankTransaction;
use Illuminate\Http\Request;

/** Banking over JSON: accounts, statement lines, categorize, match, reconcile, CSV import. */
class BankingController extends ApiController
{
    private function accountArray(BankAccount $a): array
    {
        return ['id' => $a->id, 'bank_name' => $a->bank_name, 'type' => $a->type, 'account_last4' => $a->account_last4,
            'opening_balance' => (float) $a->opening_balance, 'balance' => (float) $a->balance,
            'pending' => $a->transactions()->where(fn ($q) => $q->where('counted', false)->orWhereNull('category'))->count()];
    }

    public function accounts(Request $request)
    {
        $accounts = BankAccount::where('company_id', $this->cid($request))->orderBy('bank_name')->get();
        return response()->json(['data' => $accounts->map(fn ($a) => $this->accountArray($a))->all()]);
    }

    public function storeAccount(Request $request)
    {
        $data = $request->validate([
            'bank_name' => 'required|string|max:80', 'type' => 'required|in:Bank,Credit Card,Cash',
            'account_last4' => 'nullable|string|max:4', 'opening_balance' => 'nullable|numeric',
        ]);
        $account = BankAccount::create($data + ['company_id' => $this->cid($request), 'balance' => $data['opening_balance'] ?? 0]);
        return response()->json(['data' => $this->accountArray($account)], 201);
    }

    public function updateAccount(Request $request, int $id)
    {
        $account = BankAccount::where('company_id', $this->cid($request))->findOrFail($id);
        $data = $request->validate([
            'bank_name' => 'required|string|max:80', 'type' => 'required|in:Bank,Credit Card,Cash',
            'account_last4' => 'nullable|string|max:4',
        ]);
        $account->update($data);
        return response()->json(['data' => $this->accountArray($account->fresh())]);
    }

    public function destroyAccount(Request $request, int $id)
    {
        BankAccount::where('company_id', $this->cid($request))->findOrFail($id)->delete();
        return response()->json(['message' => 'Account deleted.']);
    }

    private function txnArray(BankTransaction $t): array
    {
        return ['id' => $t->id, 'date' => $t->date?->format('Y-m-d'), 'description' => $t->description,
            'amount' => (float) $t->amount, 'category' => $t->category, 'source' => $t->source,
            'counted' => (bool) $t->counted, 'matched_ref' => $t->matched_ref, 'payment_id' => $t->payment_id];
    }

    public function transactions(Request $request, int $id)
    {
        $account = BankAccount::where('company_id', $this->cid($request))->findOrFail($id);
        $txns = $account->transactions()->orderByDesc('date')->orderByDesc('id')->get();
        return response()->json(['account' => $this->accountArray($account), 'data' => $txns->map(fn ($t) => $this->txnArray($t))->all()]);
    }

    public function storeTransaction(Request $request, int $id)
    {
        $account = BankAccount::where('company_id', $this->cid($request))->findOrFail($id);
        $data = $request->validate([
            'date' => 'required|date', 'description' => 'required|string|max:200',
            'amount' => 'required|numeric|not_in:0', 'category' => 'nullable|string|max:60',
        ]);
        $txn = BankTransaction::create([
            'bank_account_id' => $account->id, 'date' => $data['date'], 'description' => $data['description'],
            'amount' => $data['amount'], 'category' => $data['category'] ?? null, 'source' => 'manual', 'counted' => true,
        ]);
        $account->increment('balance', $data['amount']);
        return response()->json(['data' => $this->txnArray($txn)], 201);
    }

    public function categorize(Request $request, int $id)
    {
        $txn = BankTransaction::findOrFail($id);
        $this->ownTxn($request, $txn);
        $data = $request->validate(['category' => 'required|string|max:60']);
        $txn->update(['category' => $data['category'], 'counted' => true]);
        $txn->bankAccount->increment('balance', $txn->amount);
        return response()->json(['data' => $this->txnArray($txn->fresh())]);
    }

    public function uncategorize(Request $request, int $id)
    {
        $txn = BankTransaction::findOrFail($id);
        $this->ownTxn($request, $txn);
        if ($txn->counted) {
            $txn->bankAccount->decrement('balance', $txn->amount);
        }
        $txn->update(['category' => null, 'counted' => false, 'matched_ref' => null]);
        return response()->json(['data' => $this->txnArray($txn->fresh())]);
    }

    public function match(Request $request, int $id)
    {
        $txn = BankTransaction::findOrFail($id);
        $this->ownTxn($request, $txn);
        $data = $request->validate(['matched_ref' => 'required|string|max:40', 'category' => 'nullable|string|max:60']);
        if (! $txn->counted) {
            $txn->bankAccount->increment('balance', $txn->amount);
        }
        $txn->update(['matched_ref' => $data['matched_ref'], 'category' => $data['category'] ?? $txn->category ?? 'Matched', 'counted' => true]);
        return response()->json(['data' => $this->txnArray($txn->fresh())]);
    }

    public function unmatch(Request $request, int $id)
    {
        $txn = BankTransaction::findOrFail($id);
        $this->ownTxn($request, $txn);
        if ($txn->counted) {
            $txn->bankAccount->decrement('balance', $txn->amount);
        }
        $txn->update(['matched_ref' => null, 'counted' => false]);
        return response()->json(['data' => $this->txnArray($txn->fresh())]);
    }

    public function destroyTransaction(Request $request, int $id)
    {
        $txn = BankTransaction::findOrFail($id);
        $this->ownTxn($request, $txn);
        if ($txn->payment_id) {
            return response()->json(['message' => 'This line belongs to a recorded payment. Delete the payment instead.'], 422);
        }
        if ($txn->counted) {
            $txn->bankAccount->decrement('balance', $txn->amount);
        }
        $txn->delete();
        return response()->json(['message' => 'Line deleted.']);
    }

    public function reconcile(Request $request, int $id)
    {
        $account = BankAccount::where('company_id', $this->cid($request))->findOrFail($id);
        $data = $request->validate(['statement_date' => 'required|date', 'statement_balance' => 'required|numeric']);
        $bookAtDate = (float) $account->opening_balance + (float) $account->transactions()
            ->where('counted', true)->whereDate('date', '<=', $data['statement_date'])->sum('amount');
        $diff = round($bookAtDate - (float) $data['statement_balance'], 2);
        if ($diff !== 0.0) {
            return response()->json(['message' => 'The book balance at that date is SAR '.number_format($bookAtDate, 2).', which differs from the statement by SAR '.number_format($diff, 2).'. Reconcile refused.'], 422);
        }
        $account->update(['reconciled_at' => $data['statement_date']]);
        return response()->json(['message' => 'Account reconciled to '.$data['statement_date'].'.', 'book_balance' => $bookAtDate]);
    }

    public function import(Request $request, int $id)
    {
        $account = BankAccount::where('company_id', $this->cid($request))->findOrFail($id);
        $request->validate(['file' => 'required|file']);
        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $imported = 0;
        $first = true;
        while (($row = fgetcsv($handle)) !== false) {
            if ($first) {
                $first = false;
                if (! is_numeric(str_replace([',', ' '], '', $row[2] ?? ''))) {
                    continue; // header row
                }
            }
            if (count($row) < 3) {
                continue;
            }
            BankTransaction::create([
                'bank_account_id' => $account->id, 'date' => date('Y-m-d', strtotime($row[0])),
                'description' => trim($row[1]), 'amount' => (float) str_replace(',', '', $row[2]),
                'source' => 'import', 'counted' => false,
            ]);
            $imported++;
        }
        fclose($handle);
        return response()->json(['message' => "{$imported} statement lines imported as uncategorized.", 'imported' => $imported]);
    }

    private function ownTxn(Request $request, BankTransaction $txn): void
    {
        abort_unless($txn->bankAccount && (int) $txn->bankAccount->company_id === $this->cid($request), 404);
    }
}
