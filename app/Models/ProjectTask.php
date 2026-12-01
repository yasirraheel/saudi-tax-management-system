<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectTask extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['billable' => 'boolean'];

    public function project() { return $this->belongsTo(Project::class); }
    public function timesheets() { return $this->hasMany(Timesheet::class, 'task_id'); }
}
