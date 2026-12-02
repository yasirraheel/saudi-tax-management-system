<?php

namespace App\Http\Controllers\Api;

use App\Models\Lead;
use Illuminate\Http\Request;

/** Platform admin Leads CRM over JSON (mirrors the web admin module). */
class AdminLeadsController extends ApiController
{
    private function leadArray(Lead $l): array
    {
        return [
            'id' => $l->id, 'business_name' => $l->business_name, 'category' => $l->category,
            'city' => $l->city, 'phone' => $l->phone, 'email' => $l->email, 'website' => $l->website,
            'address' => $l->address, 'description' => $l->description, 'services' => $l->services,
            'rating' => $l->rating, 'reviews_count' => $l->reviews_count,
            'maps_url' => $l->maps_url, 'source' => $l->source, 'status' => $l->status,
            'status_label' => $l->statusLabel(), 'notes' => $l->notes,
            'contacted_at' => $l->contacted_at?->toDateString(), 'follow_up_at' => $l->follow_up_at?->toDateString(),
            'whatsapp_url' => $l->whatsappUrl(),
        ];
    }

    private function stats(): array
    {
        return [
            'total' => Lead::count(),
            'new' => Lead::where('status', 'new')->count(),
            'contacted' => Lead::whereIn('status', ['contacted', 'replied', 'interested'])->count(),
            'replied' => Lead::whereIn('status', ['replied', 'interested'])->count(),
            'deals' => Lead::where('status', 'deal_done')->count(),
        ];
    }

    public function index(Request $request)
    {
        $query = Lead::query()->orderByDesc('id');
        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($w) use ($search) {
                $w->where('business_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($city = $request->query('city')) {
            $query->where('city', $city);
        }
        return response()->json(['data' => [
            'leads' => $query->get()->map(fn ($l) => $this->leadArray($l))->all(),
            'stats' => $this->stats(),
            'statuses' => Lead::STATUSES,
            'cities' => Lead::whereNotNull('city')->distinct()->orderBy('city')->pluck('city')->all(),
        ]]);
    }

    public function store(Request $request)
    {
        $lead = Lead::create($this->validated($request));
        return response()->json(['data' => $this->leadArray($lead), 'message' => 'Lead added: ' . $lead->business_name . '.']);
    }

    public function update(Request $request, int $id)
    {
        $lead = Lead::findOrFail($id);
        $lead->update($this->validated($request));
        return response()->json(['data' => $this->leadArray($lead), 'message' => 'Lead updated: ' . $lead->business_name . '.']);
    }

    public function status(Request $request, int $id)
    {
        $lead = Lead::findOrFail($id);
        $status = (string) $request->input('status', 'new');
        if (! array_key_exists($status, Lead::STATUSES)) {
            return response()->json(['message' => 'That status is not valid.'], 422);
        }
        $lead->status = $status;
        if (in_array($status, ['contacted', 'replied', 'interested', 'deal_done'], true) && ! $lead->contacted_at) {
            $lead->contacted_at = now()->toDateString();
        }
        $lead->save();
        return response()->json([
            'data' => $this->leadArray($lead),
            'stats' => $this->stats(),
            'message' => $lead->business_name . ' moved to ' . $lead->statusLabel() . '.',
        ]);
    }

    public function destroy(int $id)
    {
        $lead = Lead::findOrFail($id);
        $name = $lead->business_name;
        $lead->delete();
        return response()->json(['message' => 'Lead removed: ' . $name . '.']);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'services' => ['nullable', 'string'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'reviews_count' => ['nullable', 'integer', 'min:0'],
            'maps_url' => ['nullable', 'string', 'max:1000'],
            'source' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'string', 'in:' . implode(',', array_keys(Lead::STATUSES))],
            'notes' => ['nullable', 'string'],
            'contacted_at' => ['nullable', 'date'],
            'follow_up_at' => ['nullable', 'date'],
        ]);
        $data['source'] = $data['source'] ?? 'Manual';
        return $data;
    }
}
