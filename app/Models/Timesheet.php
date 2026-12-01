<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Timesheet extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['date' => 'date', 'billable' => 'boolean'];

    public function project() { return $this->belongsTo(Project::class); }
    public function task() { return $this->belongsTo(ProjectTask::class, 'task_id'); }
    public function user() { return $this->belongsTo(User::class); }
    public function invoice() { return $this->belongsTo(Invoice::class); }

    public function projectUser()
    {
        return $this->belongsTo(ProjectUser::class, 'user_id', 'user_id')
            ->where('project_users.project_id', $this->project_id);
    }

    public function hours(): float
    {
        return $this->minutes / 60;
    }

    public function billingStatus(): string
    {
        if (! $this->billable) {
            return 'Non-Billable';
        }
        return $this->invoice_id ? 'Invoiced' : 'Billable';
    }
}
