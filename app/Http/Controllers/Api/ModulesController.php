<?php

namespace App\Http\Controllers\Api;

use App\Models\Budget;
use App\Models\Document;
use App\Models\Project;
use App\Models\Timesheet;
use Illuminate\Http\Request;

/** Time Tracking, Budgets and Documents for the mobile app. */
class ModulesController extends ApiController
{
    public function projects(Request $request)
    {
        $projects = Project::with(['contact', 'tasks'])->where('company_id', $this->cid($request))->orderBy('name')->get()
            ->map(fn ($p) => [
                'id' => $p->id, 'name' => $p->name, 'code' => $p->code, 'contact_id' => $p->contact_id,
                'customer' => $p->contact->name ?? '', 'billing_method' => $p->billing_method,
                'billing_amount' => (float) $p->billing_amount, 'status' => $p->status,
                'hours_logged' => round($p->totalMinutes() / 60, 2), 'billed_value' => round($p->billedValue(), 2),
                'tasks' => $p->tasks->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'rate' => $t->rate !== null ? (float) $t->rate : null, 'billable' => (bool) $t->billable])->values(),
            ]);
        return response()->json(['data' => $projects]);
    }

    public function storeProject(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:60'],
            'contact_id' => ['required', 'integer'],
            'billing_method' => ['required', 'in:'.implode(',', Project::BILLING_METHODS)],
            'billing_amount' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'in:Active,Inactive,Completed'],
        ]);
        $project = Project::create($data + ['company_id' => $this->cid($request), 'status' => $data['status'] ?? 'Active']);
        return response()->json(['data' => ['id' => $project->id, 'name' => $project->name]], 201);
    }

    public function updateProject(Request $request, int $id)
    {
        $project = Project::where('company_id', $this->cid($request))->findOrFail($id);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:60'],
            'contact_id' => ['required', 'integer'],
            'billing_method' => ['required', 'in:'.implode(',', Project::BILLING_METHODS)],
            'billing_amount' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'in:Active,Inactive,Completed'],
        ]);
        $project->update($data);
        return response()->json(['data' => ['id' => $project->id, 'name' => $project->name]]);
    }

    public function timesheets(Request $request)
    {
        $entries = Timesheet::with(['project', 'task', 'user'])->where('company_id', $this->cid($request))
            ->orderByDesc('date')->limit(200)->get()
            ->map(fn ($t) => [
                'id' => $t->id, 'date' => $t->date->toDateString(),
                'project' => $t->project->name ?? '', 'project_id' => $t->project_id,
                'task' => $t->task->name ?? '', 'task_id' => $t->task_id, 'user' => $t->user->name ?? '',
                'minutes' => $t->minutes, 'hours' => round($t->minutes / 60, 2),
                'billable' => (bool) $t->billable, 'status' => $t->billingStatus(), 'notes' => $t->notes,
            ]);
        return response()->json(['data' => $entries]);
    }

    public function storeTimesheet(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'project_id' => ['required', 'integer'],
            'task_id' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer'],
            'minutes' => ['required', 'integer', 'min:1'],
            'billable' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $entry = Timesheet::create([
            'company_id' => $this->cid($request),
            'project_id' => $data['project_id'], 'task_id' => $data['task_id'] ?? null,
            'user_id' => $data['user_id'] ?? $request->user()->id,
            'date' => $data['date'], 'minutes' => $data['minutes'],
            'billable' => $data['billable'] ?? true, 'notes' => $data['notes'] ?? null,
        ]);
        return response()->json(['data' => ['id' => $entry->id]], 201);
    }

    public function updateTimesheet(Request $request, int $id)
    {
        $entry = Timesheet::where('company_id', $this->cid($request))->findOrFail($id);
        $data = $request->validate([
            'date' => ['required', 'date'],
            'project_id' => ['required', 'integer'],
            'task_id' => ['nullable', 'integer'],
            'minutes' => ['required', 'integer', 'min:1'],
            'billable' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $entry->update([
            'project_id' => $data['project_id'], 'task_id' => $data['task_id'] ?? null,
            'date' => $data['date'], 'minutes' => $data['minutes'],
            'billable' => $data['billable'] ?? true, 'notes' => $data['notes'] ?? null,
        ]);
        return response()->json(['data' => ['id' => $entry->id]]);
    }

    public function budgets(Request $request)
    {
        $budgets = Budget::where('company_id', $this->cid($request))->orderByDesc('fiscal_year')->get()
            ->map(fn ($b) => [
                'id' => $b->id, 'name' => $b->name, 'fiscal_year' => $b->fiscal_year, 'period' => $b->period,
                'accounts' => collect($b->amounts ?? [])->map(fn ($months, $accountId) => [
                    'account_id' => (int) $accountId, 'total' => round(array_sum($months), 2),
                ])->values(),
            ]);
        return response()->json(['data' => $budgets]);
    }

    public function documents(Request $request)
    {
        $docs = Document::with('uploader')->where('company_id', $this->cid($request))
            ->when($request->filled('folder'), fn ($q) => $q->where('folder', $request->query('folder')))
            ->orderByDesc('created_at')->limit(200)->get()
            ->map(fn ($d) => [
                'id' => $d->id, 'name' => $d->original_name, 'folder' => $d->folder,
                'type' => $d->typeLabel(), 'size' => $d->size,
                'uploaded_by' => $d->uploader->name ?? '', 'uploaded_on' => $d->created_at->format('d M Y'),
            ]);
        return response()->json(['data' => $docs]);
    }
}
