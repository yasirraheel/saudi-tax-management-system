<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Controllers\App\Concerns\HandlesDocumentLines;
use App\Models\Contact;
use App\Models\Expense;
use App\Models\RecurringProfile;
use App\Support\CurrentCompany;
use App\Support\RecurringGenerator;
use Illuminate\Http\Request;

class RecurringController extends Controller
{
    use HandlesDocumentLines;

    public function index(Request $request)
    {
        $cid = CurrentCompany::id();
        $type = $request->query('type');
        $query = RecurringProfile::with('contact')->where('company_id', $cid);
        if (in_array($type, ['invoice', 'bill', 'expense'], true)) {
            $query->where('type', $type);
        }
        $profiles = $query->orderBy('next_run_on')->get();
        $all = RecurringProfile::where('company_id', $cid)->get();
        $stats = [
            'active' => $all->where('status', 'Active')->count(),
            'paused' => $all->where('status', 'Paused')->count(),
            'generated' => (int) $all->sum('occurrences_done'),
            'due' => $all->filter(fn ($p) => RecurringGenerator::isDue($p))->count(),
        ];
        return view('app.recurring.index', ['profiles' => $profiles, 'stats' => $stats, 'type' => $type]);
    }

    public function create(Request $request)
    {
        $cid = CurrentCompany::id();
        $preset = $request->query('type');
        return view('app.recurring.create', $this->formData($cid) + ['presetType' => in_array($preset, ['invoice', 'bill', 'expense'], true) ? $preset : 'invoice']);
    }

    public function store(Request $request)
    {
        $cid = CurrentCompany::id();
        $data = $this->validateProfile($request, $cid);
        if ($data === null) {
            return back()->withInput()->with('error', 'Add at least one line with a description or an item.');
        }
        $profile = RecurringProfile::create($data + [
            'company_id' => $cid,
            'next_run_on' => $data['starts_on'],
            'status' => 'Active',
        ]);
        return redirect()->route('app.recurring.index', ['type' => $profile->type])
            ->with('success', "{$profile->typeLabel()} '{$profile->name}' created. First run on {$profile->next_run_on->format('d M Y')}.");
    }

    public function edit(int $id)
    {
        $cid = CurrentCompany::id();
        $profile = RecurringProfile::where('company_id', $cid)->findOrFail($id);
        return view('app.recurring.edit', $this->formData($cid) + ['profile' => $profile]);
    }

    public function update(Request $request, int $id)
    {
        $cid = CurrentCompany::id();
        $profile = RecurringProfile::where('company_id', $cid)->findOrFail($id);
        $data = $this->validateProfile($request, $cid);
        if ($data === null) {
            return back()->withInput()->with('error', 'Add at least one line with a description or an item.');
        }
        // The schedule restarts from the edited start date only when nothing has run yet.
        if ((int) $profile->occurrences_done === 0) {
            $data['next_run_on'] = $data['starts_on'];
        }
        $profile->update($data);
        return redirect()->route('app.recurring.index', ['type' => $profile->type])->with('success', "Recurring profile '{$profile->name}' updated.");
    }

    public function pause(int $id)
    {
        $profile = $this->find($id);
        if ($profile->status === 'Active') {
            $profile->update(['status' => 'Paused']);
        }
        return back()->with('success', "Recurring profile '{$profile->name}' paused.");
    }

    public function resume(int $id)
    {
        $profile = $this->find($id);
        if ($profile->status === 'Paused') {
            $profile->update(['status' => 'Active']);
        }
        return back()->with('success', "Recurring profile '{$profile->name}' resumed.");
    }

    public function generateNow(int $id)
    {
        $profile = $this->find($id);
        if ($profile->status === 'Stopped') {
            return back()->with('error', "Recurring profile '{$profile->name}' has stopped and cannot generate more documents.");
        }
        $number = RecurringGenerator::generateOnce($profile);
        $kind = ['invoice' => 'invoice', 'bill' => 'bill', 'expense' => 'expense'][$profile->type];
        return back()->with('success', "Generated {$kind} {$number} from '{$profile->name}'.");
    }

    public function runDue()
    {
        $cid = CurrentCompany::id();
        $count = 0;
        foreach (RecurringProfile::where('company_id', $cid)->where('status', 'Active')->get() as $profile) {
            $guard = 0;
            while (RecurringGenerator::isDue($profile) && $guard++ < 100) {
                RecurringGenerator::generateOnce($profile);
                $count++;
                $profile->refresh();
            }
        }
        return back()->with('success', $count > 0 ? "Generated {$count} due document(s)." : 'Nothing was due. No documents generated.');
    }

    public function destroy(int $id)
    {
        $profile = $this->find($id);
        $name = $profile->name;
        $profile->delete();
        return redirect()->route('app.recurring.index')->with('success', "Recurring profile '{$name}' deleted. Documents it already generated are kept.");
    }

    private function find(int $id): RecurringProfile
    {
        return RecurringProfile::where('company_id', CurrentCompany::id())->findOrFail($id);
    }

    private function formData(int $cid): array
    {
        return [
            'contacts' => Contact::where('company_id', $cid)->get(),
            'customers' => Contact::where('company_id', $cid)->whereIn('type', ['Customer', 'Both'])->get(),
            'suppliers' => Contact::where('company_id', $cid)->whereIn('type', ['Supplier', 'Both'])->get(),
            'taxes' => $this->taxes($cid),
            'items' => $this->items($cid),
            'categories' => Expense::where('company_id', $cid)->distinct()->pluck('category')->filter()->values(),
        ];
    }

    /** Returns the profile payload, or null when an invoice or bill profile has no real lines. */
    private function validateProfile(Request $request, int $cid): ?array
    {
        $data = $request->validate([
            'type' => 'required|in:invoice,bill,expense',
            'name' => 'required|string|max:120',
            'contact_id' => 'nullable|exists:contacts,id',
            'paid_to' => 'nullable|string|max:120',
            'category' => 'nullable|string|max:120',
            'gross_amount' => 'nullable|numeric|min:0',
            'tax_id' => 'nullable|exists:taxes,id',
            'tax_mode' => 'required|in:exclusive,inclusive',
            'discount_level' => 'nullable|in:line,transaction',
            'discount_pct' => 'nullable|numeric|min:0|max:100',
            'discount_after_tax' => 'nullable|boolean',
            'notes' => 'nullable|string|max:1000',
            'frequency_unit' => 'required|in:day,week,month,year',
            'frequency_every' => 'required|integer|min:1|max:365',
            'starts_on' => 'required|date',
            'ends_on' => 'nullable|date|after_or_equal:starts_on',
            'occurrences_limit' => 'nullable|integer|min:1|max:1000',
        ]);
        $payload = [
            'type' => $data['type'],
            'name' => $data['name'],
            'contact_id' => null, 'paid_to' => null, 'category' => null, 'gross_amount' => null,
            'tax_id' => null, 'lines' => null,
            'discount_level' => 'line', 'discount_pct' => 0, 'discount_after_tax' => false,
            'tax_mode' => $data['tax_mode'], 'notes' => $data['notes'] ?? null,
            'frequency_unit' => $data['frequency_unit'], 'frequency_every' => $data['frequency_every'],
            'starts_on' => $data['starts_on'], 'ends_on' => $data['ends_on'] ?? null,
            'occurrences_limit' => $data['occurrences_limit'] ?? null,
        ];
        if ($data['type'] === 'expense') {
            $payload['paid_to'] = $data['paid_to'] ?? null;
            $payload['category'] = $data['category'] ?? null;
            $payload['gross_amount'] = $data['gross_amount'] ?? 0;
            $payload['tax_id'] = $data['tax_id'] ?? null;
            return $payload;
        }
        $rows = $this->lineRows($request);
        if ($rows === null) {
            return null;
        }
        $payload['contact_id'] = $data['contact_id'] ?? null;
        $payload['lines'] = json_encode(collect($rows)->map(fn ($r) => [
            'item_id' => ! empty($r['item_id']) ? (int) $r['item_id'] : null,
            'description' => (string) ($r['description'] ?? ''),
            'quantity' => (float) ($r['quantity'] ?? 1),
            'rate' => (float) ($r['rate'] ?? 0),
            'discount_pct' => (float) ($r['discount_pct'] ?? 0),
            'tax_id' => ! empty($r['tax_id']) ? (int) $r['tax_id'] : null,
        ])->values()->all());
        if ($data['type'] === 'bill') {
            $payload['discount_level'] = $data['discount_level'] ?? 'line';
            $payload['discount_pct'] = $data['discount_pct'] ?? 0;
            $payload['discount_after_tax'] = ! empty($data['discount_after_tax']);
        }
        return $payload;
    }
}
