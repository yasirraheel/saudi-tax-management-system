<?php

namespace App\Http\Controllers\Api;

use App\Models\RecurringProfile;
use App\Support\RecurringGenerator;
use Illuminate\Http\Request;

/** Recurring profiles over JSON, on the real profile schema. */
class RecurringController extends ApiController
{
    private function profileArray(RecurringProfile $p): array
    {
        return ['id' => $p->id, 'name' => $p->name, 'type' => $p->type, 'type_label' => $p->typeLabel(),
            'contact_id' => $p->contact_id, 'contact' => $p->contact->name ?? null,
            'paid_to' => $p->paid_to, 'category' => $p->category, 'gross_amount' => $p->gross_amount !== null ? (float) $p->gross_amount : null,
            'tax_id' => $p->tax_id, 'tax_mode' => $p->tax_mode, 'notes' => $p->notes,
            'discount_level' => $p->discount_level, 'discount_pct' => (float) $p->discount_pct, 'discount_after_tax' => (bool) $p->discount_after_tax,
            'frequency_unit' => $p->frequency_unit, 'frequency_every' => (int) $p->frequency_every, 'frequency_label' => $p->frequencyLabel(),
            'starts_on' => $p->starts_on?->format('Y-m-d'), 'next_run_on' => $p->next_run_on?->format('Y-m-d'),
            'ends_on' => $p->ends_on?->format('Y-m-d'), 'occurrences_limit' => $p->occurrences_limit,
            'occurrences_done' => (int) $p->occurrences_done, 'last_run_on' => $p->last_run_on?->format('Y-m-d'),
            'last_document_number' => $p->last_document_number, 'status' => $p->status, 'lines' => $p->lineRows()];
    }

    private function profileData(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:120', 'type' => 'required|in:invoice,bill,expense',
            'contact_id' => 'nullable|exists:contacts,id', 'paid_to' => 'nullable|string|max:120',
            'category' => 'nullable|string|max:60', 'gross_amount' => 'nullable|numeric|min:0',
            'tax_id' => 'nullable|exists:taxes,id', 'tax_mode' => 'nullable|in:exclusive,inclusive',
            'discount_level' => 'nullable|in:line,transaction', 'discount_pct' => 'nullable|numeric|min:0|max:100',
            'discount_after_tax' => 'nullable|boolean', 'notes' => 'nullable|string|max:1000',
            'frequency_unit' => 'required|in:day,week,month,year', 'frequency_every' => 'nullable|integer|min:1|max:36',
            'starts_on' => 'required|date', 'ends_on' => 'nullable|date', 'occurrences_limit' => 'nullable|integer|min:1|max:500',
            'lines' => 'nullable|array',
        ]);
    }

    public function index(Request $request)
    {
        $profiles = RecurringProfile::with('contact')->where('company_id', $this->cid($request))->orderBy('name')->get();
        return response()->json(['data' => $profiles->map(fn ($p) => $this->profileArray($p))->all()]);
    }

    public function store(Request $request)
    {
        $data = $this->profileData($request);
        $profile = RecurringProfile::create([
            'company_id' => $this->cid($request), 'name' => $data['name'], 'type' => $data['type'],
            'contact_id' => $data['contact_id'] ?? null, 'paid_to' => $data['paid_to'] ?? null,
            'category' => $data['category'] ?? null, 'gross_amount' => $data['gross_amount'] ?? null,
            'tax_id' => $data['tax_id'] ?? null, 'tax_mode' => $data['tax_mode'] ?? 'exclusive',
            'discount_level' => $data['discount_level'] ?? null, 'discount_pct' => $data['discount_pct'] ?? 0,
            'discount_after_tax' => ! empty($data['discount_after_tax']), 'notes' => $data['notes'] ?? null,
            'lines' => isset($data['lines']) ? json_encode($data['lines']) : null,
            'frequency_unit' => $data['frequency_unit'], 'frequency_every' => $data['frequency_every'] ?? 1,
            'starts_on' => $data['starts_on'], 'next_run_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'] ?? null, 'occurrences_limit' => $data['occurrences_limit'] ?? null,
            'status' => 'Active',
        ]);
        return response()->json(['data' => $this->profileArray($profile)], 201);
    }

    public function update(Request $request, int $id)
    {
        $profile = RecurringProfile::where('company_id', $this->cid($request))->findOrFail($id);
        $data = $this->profileData($request);
        $profile->update([
            'name' => $data['name'], 'type' => $data['type'], 'contact_id' => $data['contact_id'] ?? null,
            'paid_to' => $data['paid_to'] ?? null, 'category' => $data['category'] ?? null,
            'gross_amount' => $data['gross_amount'] ?? null, 'tax_id' => $data['tax_id'] ?? null,
            'tax_mode' => $data['tax_mode'] ?? 'exclusive', 'discount_level' => $data['discount_level'] ?? null,
            'discount_pct' => $data['discount_pct'] ?? 0, 'discount_after_tax' => ! empty($data['discount_after_tax']),
            'notes' => $data['notes'] ?? null, 'lines' => isset($data['lines']) ? json_encode($data['lines']) : $profile->lines,
            'frequency_unit' => $data['frequency_unit'], 'frequency_every' => $data['frequency_every'] ?? 1,
            'ends_on' => $data['ends_on'] ?? null, 'occurrences_limit' => $data['occurrences_limit'] ?? null,
        ]);
        return response()->json(['data' => $this->profileArray($profile->fresh())]);
    }

    public function pause(Request $request, int $id)
    {
        $profile = RecurringProfile::where('company_id', $this->cid($request))->findOrFail($id);
        $profile->update(['status' => 'Paused']);
        return response()->json(['data' => $this->profileArray($profile->fresh())]);
    }

    public function resume(Request $request, int $id)
    {
        $profile = RecurringProfile::where('company_id', $this->cid($request))->findOrFail($id);
        $profile->update(['status' => 'Active']);
        return response()->json(['data' => $this->profileArray($profile->fresh())]);
    }

    public function generate(Request $request, int $id)
    {
        $profile = RecurringProfile::where('company_id', $this->cid($request))->findOrFail($id);
        $number = RecurringGenerator::generateOnce($profile);
        return response()->json(['message' => "Generated {$number}.", 'data' => $this->profileArray($profile->fresh())]);
    }

    public function runDue(Request $request)
    {
        $count = RecurringGenerator::generateAllDue();
        return response()->json(['message' => "{$count} document(s) generated from due profiles.", 'generated' => $count]);
    }

    public function destroy(Request $request, int $id)
    {
        RecurringProfile::where('company_id', $this->cid($request))->findOrFail($id)->delete();
        return response()->json(['message' => 'Profile deleted. Generated documents are kept.']);
    }
}
