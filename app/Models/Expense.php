<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $table = 'expenses';
    protected $guarded = [];
    protected $casts = ['date' => 'date'];

    public function tax() { return $this->belongsTo(Tax::class); }

    public function account() { return $this->belongsTo(Account::class); }

    public function vendor() { return $this->belongsTo(Contact::class, 'vendor_id'); }

    public function customer() { return $this->belongsTo(Contact::class, 'customer_id'); }
    public function project() { return $this->belongsTo(Project::class); }

    public function bankAccount() { return $this->belongsTo(BankAccount::class); }

    public function lines()
    {
        return $this->hasMany(ExpenseLine::class);
    }

    public function isBillable(): bool
    {
        return ! empty($this->customer_id);
    }
}
