<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_watchlist' => 'boolean'];

    public const BILLING_METHODS = ['Fixed Cost for Project', 'Based on Project Hours', 'Based on Task Hours', 'Based on Staff Hours'];

    public function contact() { return $this->belongsTo(Contact::class); }
    public function tasks() { return $this->hasMany(ProjectTask::class); }
    public function users() { return $this->hasMany(ProjectUser::class); }
    public function timesheets() { return $this->hasMany(Timesheet::class); }

    public function totalMinutes(): int
    {
        return (int) $this->timesheets()->sum('minutes');
    }

    /** Amount this project has earned under its billing method. */
    public function billedValue(): float
    {
        return match ($this->billing_method) {
            'Fixed Cost for Project' => (float) $this->billing_amount,
            'Based on Project Hours' => $this->totalMinutes() / 60 * (float) $this->billing_amount,
            'Based on Task Hours' => (float) $this->timesheets()->with('task')->get()->sum(fn ($t) => $t->minutes / 60 * (float) ($t->task->rate ?? 0)),
            'Based on Staff Hours' => (float) $this->timesheets()->with('projectUser')->get()->sum(fn ($t) => $t->minutes / 60 * (float) ($t->projectUser->hourly_rate ?? 0)),
            default => 0.0,
        };
    }
}
