<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Support\CurrentCompany;
use App\Support\Locks;
use App\Support\DocumentCalculator;
use Illuminate\Http\Request;

class AccountingController extends Controller
{
    public const TYPES = ['Asset', 'Liability', 'Equity', 'Income', 'Expense'];

    public function index()
    {
        $cid = CurrentCompany::id();
        $entries = JournalEntry::with('lines.account')->where('company_id', $cid)->orderByDesc('date')->orderByDesc('id')->limit(8)->get();
        return view('app.accounting.index', [
            'entries' => $entries,
            'accountCount' => Account::where('company_id', $cid)->count(),
            'entryCount' => JournalEntry::where('company_id', $cid)->count(),
            'manualCount' => JournalEntry::where('company_id', $cid)->where('source', 'manual')->count(),
        ]);
    }

    // ---------- Chart of accounts ----------

    public function accounts()
    {
        $accounts = Account::where('company_id', CurrentCompany::id())->orderBy('type')->orderBy('name')->get();
        foreach ($accounts as $account) {
            $account->computedBalance = $account->balance();
        }
        return view('app.accounting.accounts', ['accounts' => $accounts->groupBy('type'), 'types' => self::TYPES]);
    }

    public function accountCreate()
    {
        return view('app.accounting.account-form', ['account' => null, 'types' => self::TYPES]);
    }

    public function accountStore(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'type' => 'required|in:'.implode(',', self::TYPES),
            'detail' => 'nullable|string|max:60',
        ]);
        $exists = Account::where('company_id', CurrentCompany::id())->get()
            ->contains(fn ($a) => strtolower($a->name) === strtolower($data['name']));
        if ($exists) {
            return back()->withInput()->with('error', 'An account with this name already exists in your chart.');
        }
        Account::create($data + ['company_id' => CurrentCompany::id(), 'is_system' => false]);
        return redirect()->route('app.accounting.accounts')->with('success', "Account {$data['name']} added to the chart.");
    }

    public function accountEdit(int $id)
    {
        return view('app.accounting.account-form', ['account' => $this->account($id), 'types' => self::TYPES]);
    }

    public function accountUpdate(Request $request, int $id)
    {
        $account = $this->account($id);
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'type' => 'required|in:'.implode(',', self::TYPES),
            'detail' => 'nullable|string|max:60',
        ]);
        $account->update($data);
        return redirect()->route('app.accounting.accounts')->with('success', 'Account updated.');
    }

    public function accountDestroy(int $id)
    {
        $account = $this->account($id);
        if ($account->is_system) {
            return back()->with('error', 'System accounts from the default Saudi chart cannot be deleted.');
        }
        if ($account->lines()->exists()) {
            return back()->with('error', 'This account has journal lines, so it cannot be deleted. It stays in the chart for the record.');
        }
        $account->delete();
        return redirect()->route('app.accounting.accounts')->with('success', "Account {$account->name} deleted.");
    }

    public function ledger(int $id)
    {
        $account = $this->account($id);
        $lines = $account->lines()->with('entry')->get()
            ->sortBy(fn ($l) => [$l->entry->date, $l->entry->id])->values();
        $running = 0.0;
        $debitNatural = in_array($account->type, ['Asset', 'Expense'], true);
        foreach ($lines as $line) {
            $running += $debitNatural ? ($line->debit - $line->credit) : ($line->credit - $line->debit);
            $line->running = round($running, 2);
        }
        return view('app.accounting.ledger', ['account' => $account, 'lines' => $lines]);
    }

    // ---------- Journals ----------

    public function journals()
    {
        $entries = JournalEntry::with('lines.account')->where('company_id', CurrentCompany::id())
            ->orderByDesc('date')->orderByDesc('id')->get();
        return view('app.accounting.journals', ['entries' => $entries]);
    }

    public function journalCreate()
    {
        return view('app.accounting.journal-form', [
            'entry' => null,
            'accountsJson' => $this->accountsJson(),
            'oldLines' => [],
        ]);
    }

    public function journalStore(Request $request)
    {
        if (Locks::blocked('Accountant', $request->input('date'))) {
            return back()->withInput()->with('error', Locks::message('Accountant'));
        }
        $parsed = $this->parseJournal($request);
        if ($parsed['error'] !== null) {
            return back()->withInput()->with('error', $parsed['error']);
        }
        $entry = JournalEntry::create([
            'company_id' => CurrentCompany::id(),
            'number' => DocumentCalculator::nextNumber(JournalEntry::class, 'JV', CurrentCompany::id()),
            'date' => $parsed['date'], 'source' => 'manual', 'notes' => $parsed['notes'],
        ]);
        foreach ($parsed['lines'] as $line) {
            JournalLine::create(['journal_entry_id' => $entry->id] + $line);
        }
        return redirect()->route('app.accounting.journals.show', $entry->number)->with('success', "Journal {$entry->number} saved. Debits equal credits, as they must.");
    }

    public function journalShow(string $number)
    {
        $entry = JournalEntry::with('lines.account')->where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        return view('app.accounting.journal-show', ['entry' => $entry]);
    }

    public function journalEdit(string $number)
    {
        $entry = $this->manualEntry($number);
        return view('app.accounting.journal-form', [
            'entry' => $entry,
            'accountsJson' => $this->accountsJson(),
            'oldLines' => $entry->lines->map(fn ($l) => [
                'account_id' => $l->account_id, 'description' => $l->description,
                'debit' => (float) $l->debit, 'credit' => (float) $l->credit,
            ])->values()->all(),
        ]);
    }

    public function journalUpdate(Request $request, string $number)
    {
        $entry = $this->manualEntry($number);
        if (Locks::blocked('Accountant', $entry->date)) {
            return back()->with('error', Locks::message('Accountant'));
        }
        $parsed = $this->parseJournal($request);
        if ($parsed['error'] !== null) {
            return back()->withInput()->with('error', $parsed['error']);
        }
        $entry->update(['date' => $parsed['date'], 'notes' => $parsed['notes']]);
        $entry->lines()->delete();
        foreach ($parsed['lines'] as $line) {
            JournalLine::create(['journal_entry_id' => $entry->id] + $line);
        }
        return redirect()->route('app.accounting.journals.show', $entry->number)->with('success', "Journal {$entry->number} updated.");
    }

    public function journalDestroy(string $number)
    {
        $entry = $this->manualEntry($number);
        if (Locks::blocked('Accountant', $entry->date)) {
            return back()->with('error', Locks::message('Accountant'));
        }
        $entry->delete();
        return redirect()->route('app.accounting.journals')->with('success', "Journal {$number} deleted.");
    }

    // ---------- Trial balance ----------

    public function trialBalance()
    {
        $accounts = Account::where('company_id', CurrentCompany::id())->orderBy('type')->orderBy('name')->get();
        $rows = [];
        $totalDebit = 0.0;
        $totalCredit = 0.0;
        foreach ($accounts as $account) {
            $debit = (float) $account->lines()->sum('debit');
            $credit = (float) $account->lines()->sum('credit');
            if ($debit == 0 && $credit == 0) {
                continue;
            }
            $net = $debit - $credit;
            $rows[] = ['account' => $account, 'debitSide' => $net > 0 ? $net : 0.0, 'creditSide' => $net < 0 ? -$net : 0.0];
            $totalDebit += $net > 0 ? $net : 0;
            $totalCredit += $net < 0 ? -$net : 0;
        }
        return view('app.accounting.trial-balance', ['rows' => $rows, 'totalDebit' => $totalDebit, 'totalCredit' => $totalCredit]);
    }

    // ---------- Helpers ----------

    private function accountsJson(): array
    {
        return Account::where('company_id', CurrentCompany::id())->orderBy('type')->orderBy('name')->get()
            ->map(fn ($a) => ['id' => $a->id, 'label' => $a->type.' · '.$a->name])->values()->all();
    }

    private function account(int $id): Account
    {
        return Account::where('company_id', CurrentCompany::id())->findOrFail($id);
    }

    private function manualEntry(string $number): JournalEntry
    {
        $entry = JournalEntry::with('lines')->where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        abort_unless($entry->source === 'manual', 403, 'System journals are edited from their document, not here.');
        return $entry;
    }

    /** Validate a manual journal: at least two lines, and total debits must equal total credits. */
    private function parseJournal(Request $request): array
    {
        $data = $request->validate([
            'date' => 'required|date',
            'notes' => 'nullable|string|max:160',
            'lines' => 'required|array|min:2',
            'lines.*.account_id' => 'nullable',
            'lines.*.debit' => 'nullable|numeric|min:0',
            'lines.*.credit' => 'nullable|numeric|min:0',
            'lines.*.description' => 'nullable|string|max:160',
        ]);
        $cid = CurrentCompany::id();
        $lines = [];
        $totalDebit = 0.0;
        $totalCredit = 0.0;
        foreach ($data['lines'] as $row) {
            $debit = (float) ($row['debit'] ?? 0);
            $credit = (float) ($row['credit'] ?? 0);
            if ($debit == 0 && $credit == 0) {
                continue;
            }
            if ($debit > 0 && $credit > 0) {
                return ['error' => 'A line can be a debit or a credit, not both. Split it into two lines.'];
            }
            $accountId = $row['account_id'] ?? null;
            if (! $accountId || ! Account::where('company_id', $cid)->where('id', $accountId)->exists()) {
                return ['error' => 'Every journal line needs an account from your chart.'];
            }
            $lines[] = ['account_id' => (int) $accountId, 'debit' => round($debit, 2), 'credit' => round($credit, 2), 'description' => $row['description'] ?? null];
            $totalDebit += $debit;
            $totalCredit += $credit;
        }
        if (count($lines) < 2) {
            return ['error' => 'A journal needs at least two lines, one debit and one credit.'];
        }
        if (round($totalDebit, 2) !== round($totalCredit, 2) || $totalDebit == 0) {
            return ['error' => 'Please ensure that the Debits and Credits are equal. Right now debits are SAR '.number_format($totalDebit, 2).' and credits are SAR '.number_format($totalCredit, 2).'.'];
        }
        return ['error' => null, 'date' => $data['date'], 'notes' => $data['notes'] ?? null, 'lines' => $lines];
    }
}
