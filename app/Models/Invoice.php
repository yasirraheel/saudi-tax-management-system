<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $table = 'invoices';
    protected $guarded = [];
    protected $casts = ['date' => 'date', 'due_date' => 'date'];

    public function contact() { return $this->belongsTo(Contact::class); }
    public function company() { return $this->belongsTo(Company::class); }
    public function tax() { return $this->belongsTo(Tax::class); }
    public function lines() { return $this->hasMany(InvoiceLine::class)->orderBy('sort'); }
    public function payments() { return $this->hasMany(Payment::class)->orderByDesc('date'); }
    public function allocations() { return $this->hasMany(PaymentAllocation::class); }
    public function creditApplications() { return $this->hasMany(CreditApplication::class); }

    public function balanceDue(): float
    {
        return round((float) $this->gross - (float) $this->amount_paid - (float) $this->credit_applied, 2);
    }

    /** Recompute the lifecycle status from payments and credits. Drafts never move on their own. */
    public function refreshStatus(): void
    {
        if ($this->status === 'Draft') {
            return;
        }
        $settled = (float) $this->amount_paid + (float) $this->credit_applied;
        $this->status = $this->balanceDue() <= 0 ? 'Paid' : ($settled > 0 ? 'Partially Paid' : 'Sent');
        $this->save();
    }
}
