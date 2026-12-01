<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JournalEntry extends Model
{
    protected $table = 'journal_entries';
    protected $guarded = [];
    protected $casts = ['date' => 'date'];

    public function lines() { return $this->hasMany(JournalLine::class); }
    public function company() { return $this->belongsTo(Company::class); }

    public function totalDebit(): float { return (float) $this->lines()->sum('debit'); }
    public function totalCredit(): float { return (float) $this->lines()->sum('credit'); }

    public function sourceLabel(): string
    {
        return match ($this->source) {
            'manual' => 'Manual journal',
            'invoice' => 'Invoice',
            'bill' => 'Bill',
            'expense' => 'Expense',
            'payment' => 'Payment',
            'credit_note' => 'Credit note',
            'vendor_credit' => 'Vendor credit',
            default => ucfirst($this->source),
        };
    }
}
