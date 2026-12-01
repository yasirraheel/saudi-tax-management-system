<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactPerson extends Model
{
    protected $table = 'contact_persons';
    protected $guarded = [];

    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }

    public function fullName(): string
    {
        return trim(implode(' ', array_filter([$this->salutation, $this->first_name, $this->last_name])));
    }
}
