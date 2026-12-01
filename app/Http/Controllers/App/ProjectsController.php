<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Project;
use App\Models\User;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;

class ProjectsController extends Controller
{
    private function formData(?Project $project = null): array
    {
        $cid = CurrentCompany::id();
        return [
            'project' => $project,
            'customers' => Contact::where('company_id', $cid)->whereIn('type', ['Customer', 'Both'])->orderBy('name')->get(),
            'users' => User::where('company_id', $cid)->orderBy('name')->get(),
            'methods' => Project::BILLING_METHODS,
        ];
    }

    public function index(Request $request)
    {
        $cid = CurrentCompany::id();
        $view = $request->query('view', 'active');
        $projects = Project::with('contact')->where('company_id', $cid)
            ->when($view === 'active', fn ($q) => $q->where('status', 'Active'))
            ->when($view === 'inactive', fn ($q) => $q->where('status', 'Inactive'))
            ->when($view === 'completed', fn ($q) => $q->where('status', 'Completed'))
            ->orderBy('name')->get();
        return view('app.projects.index', ['projects' => $projects, 'view' => $view]);
    }

    public function create()
    {
        return view('app.projects.create', $this->formData());
    }

    public function store(Request $request)
    {
        $data = $this->validateProject($request);
        $project = Project::create($data + ['company_id' => CurrentCompany::id()]);
        $this->syncChildren($request, $project);
        return redirect()->route('app.projects.show', $project->id)->with('ok', 'Project created.');
    }

    public function show(int $id)
    {
        $project = Project::with(['contact', 'tasks', 'users.user'])->where('company_id', CurrentCompany::id())->findOrFail($id);
        $entries = $project->timesheets()->with(['task', 'user'])->orderByDesc('date')->limit(50)->get();
        return view('app.projects.show', ['project' => $project, 'entries' => $entries]);
    }

    public function edit(int $id)
    {
        $project = Project::with(['tasks', 'users'])->where('company_id', CurrentCompany::id())->findOrFail($id);
        return view('app.projects.edit', $this->formData($project));
    }

    public function update(Request $request, int $id)
    {
        $project = Project::where('company_id', CurrentCompany::id())->findOrFail($id);
        $project->update($this->validateProject($request));
        $this->syncChildren($request, $project);
        return redirect()->route('app.projects.show', $project->id)->with('ok', 'Project updated.');
    }

    public function destroy(int $id)
    {
        Project::where('company_id', CurrentCompany::id())->findOrFail($id)->delete();
        return redirect()->route('app.projects.index')->with('ok', 'Project deleted.');
    }

    private function validateProject(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:60'],
            'contact_id' => ['required', 'integer'],
            'billing_method' => ['required', 'in:'.implode(',', Project::BILLING_METHODS)],
            'billing_amount' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
            'cost_budget' => ['nullable', 'numeric', 'min:0'],
            'revenue_budget' => ['nullable', 'numeric', 'min:0'],
            'hours_budget' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:Active,Inactive,Completed'],
        ]);
        $data['is_watchlist'] = $request->boolean('is_watchlist');
        $data['billing_amount'] = $data['billing_amount'] ?? 0;
        return $data;
    }

    private function syncChildren(Request $request, Project $project): void
    {
        $cid = CurrentCompany::id();
        $project->tasks()->delete();
        foreach ((array) $request->input('tasks', []) as $row) {
            if (trim((string) ($row['name'] ?? '')) === '') {
                continue;
            }
            $project->tasks()->create([
                'company_id' => $cid,
                'name' => $row['name'],
                'description' => $row['description'] ?? null,
                'billable' => ! empty($row['billable']),
                'rate' => $row['rate'] ?? null,
            ]);
        }
        $project->users()->delete();
        foreach ((array) $request->input('members', []) as $row) {
            if (empty($row['user_id'])) {
                continue;
            }
            $project->users()->create([
                'company_id' => $cid,
                'user_id' => (int) $row['user_id'],
                'hourly_rate' => $row['hourly_rate'] ?? null,
            ]);
        }
    }
}
