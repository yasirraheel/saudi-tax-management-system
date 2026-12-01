<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Timesheet;
use App\Models\User;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;

class TimesheetsController extends Controller
{
    public function index(Request $request)
    {
        $cid = CurrentCompany::id();
        $view = $request->query('view', 'all');
        $entries = Timesheet::with(['project', 'task', 'user'])->where('company_id', $cid)
            ->when($view === 'billable', fn ($q) => $q->where('billable', true)->whereNull('invoice_id'))
            ->when($view === 'non-billable', fn ($q) => $q->where('billable', false))
            ->when($view === 'yet-to-invoice', fn ($q) => $q->where('billable', true)->whereNull('invoice_id'))
            ->when($view === 'invoiced', fn ($q) => $q->whereNotNull('invoice_id'))
            ->when($request->filled('project'), fn ($q) => $q->where('project_id', $request->query('project')))
            ->when($request->filled('user'), fn ($q) => $q->where('user_id', $request->query('user')))
            ->orderByDesc('date')->orderByDesc('id')->paginate(30)->withQueryString();
        return view('app.timesheets.index', [
            'entries' => $entries, 'view' => $view,
            'projects' => Project::where('company_id', $cid)->orderBy('name')->get(),
            'users' => User::where('company_id', $cid)->orderBy('name')->get(),
            'totalMinutes' => (int) Timesheet::where('company_id', $cid)->sum('minutes'),
        ]);
    }

    public function create(Request $request)
    {
        $cid = CurrentCompany::id();
        $projects = Project::with('tasks')->where('company_id', $cid)->where('status', 'Active')->orderBy('name')->get();
        return view('app.timesheets.create', [
            'projects' => $projects,
            'users' => User::where('company_id', $cid)->orderBy('name')->get(),
            'presetProject' => $request->query('project'),
        ]);
    }

    public function store(Request $request)
    {
        $cid = CurrentCompany::id();
        $data = $request->validate([
            'date' => ['required', 'date'],
            'project_id' => ['required', 'integer'],
            'task_id' => ['nullable', 'integer'],
            'user_id' => ['required', 'integer'],
            'time_spent' => ['required', 'string', 'regex:/^\d{1,3}:[0-5]\d$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        [$h, $m] = array_map('intval', explode(':', $data['time_spent']));
        $project = Project::where('company_id', $cid)->findOrFail($data['project_id']);
        Timesheet::create([
            'company_id' => $cid,
            'project_id' => $project->id,
            'task_id' => $data['task_id'] ?? null,
            'user_id' => $data['user_id'],
            'date' => $data['date'],
            'minutes' => $h * 60 + $m,
            'billable' => $request->boolean('billable', true),
            'notes' => $data['notes'] ?? null,
        ]);
        return redirect()->route('app.timesheets.index')->with('ok', 'Time logged.');
    }

    public function destroy(int $id)
    {
        Timesheet::where('company_id', CurrentCompany::id())->findOrFail($id)->delete();
        return redirect()->route('app.timesheets.index')->with('ok', 'Entry deleted.');
    }
}
