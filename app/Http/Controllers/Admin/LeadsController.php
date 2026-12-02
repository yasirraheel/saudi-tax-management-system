<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\Request;

class LeadsController extends Controller
{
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

        $stats = [
            'total' => Lead::count(),
            'new' => Lead::where('status', 'new')->count(),
            'contacted' => Lead::whereIn('status', ['contacted', 'replied', 'interested'])->count(),
            'replied' => Lead::whereIn('status', ['replied', 'interested'])->count(),
            'deals' => Lead::where('status', 'deal_done')->count(),
        ];

        return view('admin.leads.index', [
            'leads' => $query->paginate(50)->withQueryString(),
            'stats' => $stats,
            'statuses' => Lead::STATUSES,
            'cities' => Lead::whereNotNull('city')->distinct()->orderBy('city')->pluck('city'),
            'filters' => ['q' => $search, 'status' => (string) $request->query('status', ''), 'city' => (string) $request->query('city', '')],
        ]);
    }

    public function show(Lead $lead)
    {
        return view('admin.leads.show', ['lead' => $lead, 'statuses' => Lead::STATUSES]);
    }

    public function create()
    {
        return view('admin.leads.create', ['statuses' => Lead::STATUSES]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        Lead::create($data);
        return redirect()->route('admin.leads.index')->with('success', 'Lead added: ' . $data['business_name'] . '.');
    }

    public function edit(Lead $lead)
    {
        return view('admin.leads.edit', ['lead' => $lead, 'statuses' => Lead::STATUSES]);
    }

    public function update(Request $request, Lead $lead)
    {
        $lead->update($this->validated($request));
        return redirect()->route('admin.leads.index')->with('success', 'Lead updated: ' . $lead->business_name . '.');
    }

    /** Quick pipeline move from the list (status dropdown per row, AJAX). */
    public function status(Request $request, Lead $lead)
    {
        $status = (string) $request->input('status', 'new');
        if (! array_key_exists($status, Lead::STATUSES)) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'That status is not valid.'], 422);
            }
            return back()->with('error', 'That status is not valid.');
        }
        $lead->status = $status;
        if (in_array($status, ['contacted', 'replied', 'interested', 'deal_done'], true) && ! $lead->contacted_at) {
            $lead->contacted_at = now()->toDateString();
        }
        $lead->save();
        $message = $lead->business_name . ' moved to ' . $lead->statusLabel() . '.';
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'contacted_at' => $lead->contacted_at?->toDateString(),
                'stats' => [
                    'total' => Lead::count(),
                    'new' => Lead::where('status', 'new')->count(),
                    'contacted' => Lead::whereIn('status', ['contacted', 'replied', 'interested'])->count(),
                    'replied' => Lead::whereIn('status', ['replied', 'interested'])->count(),
                    'deals' => Lead::where('status', 'deal_done')->count(),
                ],
            ]);
        }
        return back()->with('success', $message);
    }

    public function destroy(Lead $lead)
    {
        $name = $lead->business_name;
        $lead->delete();
        return back()->with('success', 'Lead removed: ' . $name . '.');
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
