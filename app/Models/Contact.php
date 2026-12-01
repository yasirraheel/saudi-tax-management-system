<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    protected $table = 'contacts';
    protected $guarded = [];
    protected $casts = [
        'portal_enabled' => 'boolean',
        'opening_balance' => 'decimal:2',
        'custom_fields' => 'array',
    ];

    public function persons()
    {
        return $this->hasMany(ContactPerson::class);
    }

    public function addresses()
    {
        return $this->hasMany(ContactAddress::class);
    }

    public function ledgerAccount()
    {
        return $this->belongsTo(Account::class, 'ledger_account_id');
    }

    public function isCustomerSide(): bool
    {
        return in_array($this->type, ['Customer', 'Both'], true);
    }

    public function isSupplierSide(): bool
    {
        return in_array($this->type, ['Supplier', 'Both'], true);
    }

    /**
     * Open balance: opening balance plus the unpaid part of invoices
     * or bills, minus open (unused) credits on the same side.
     */
    public function outstanding(): float
    {
        $cid = $this->company_id;
        $total = (float) $this->opening_balance;
        if ($this->isCustomerSide()) {
            $total += Invoice::where('company_id', $cid)->where('contact_id', $this->id)->get()->sum(fn ($i) => $i->balanceDue());
            $total -= CreditNote::where('company_id', $cid)->where('contact_id', $this->id)->get()->sum(fn ($c) => $c->balance());
        }
        if ($this->isSupplierSide()) {
            $total += Bill::where('company_id', $cid)->where('contact_id', $this->id)->get()->sum(fn ($b) => $b->balanceDue());
            $total -= VendorCredit::where('company_id', $cid)->where('contact_id', $this->id)->get()->sum(fn ($c) => $c->balance());
        }
        return round($total, 2);
    }

    /** Open (unused) credit held for this contact. */
    public function unusedCredits(): float
    {
        $cid = $this->company_id;
        $total = 0.0;
        if ($this->isCustomerSide()) {
            $total += CreditNote::where('company_id', $cid)->where('contact_id', $this->id)->get()->sum(fn ($c) => $c->balance());
        }
        if ($this->isSupplierSide()) {
            $total += VendorCredit::where('company_id', $cid)->where('contact_id', $this->id)->get()->sum(fn ($c) => $c->balance());
        }
        return round($total, 2);
    }
}
