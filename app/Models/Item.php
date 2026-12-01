<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    protected $guarded = [];
    protected $casts = [
        'is_active' => 'boolean',
        'sales_info' => 'boolean',
        'purchase_info' => 'boolean',
        'is_digital_service' => 'boolean',
    ];

    public function company() { return $this->belongsTo(Company::class); }

    public function salesAccount() { return $this->belongsTo(Account::class, 'sales_account_id'); }

    public function purchaseAccount() { return $this->belongsTo(Account::class, 'purchase_account_id'); }

    public function tax() { return $this->belongsTo(Tax::class); }

    public function preferredVendor() { return $this->belongsTo(Contact::class, 'preferred_vendor_id'); }
}
