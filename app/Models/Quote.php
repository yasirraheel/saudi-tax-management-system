<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Quote extends Model
{
    protected $table = 'quotes';
    protected $guarded = [];
    protected $casts = ['date' => 'date', 'expiry_date' => 'date'];
    public function contact() { return $this->belongsTo(Contact::class); }
    public function company() { return $this->belongsTo(Company::class); }
    public function tax() { return $this->belongsTo(Tax::class); }
    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function lines() { return $this->hasMany(QuoteLine::class)->orderBy('sort'); }

    /** Draft and Sent quotes past their expiry date read as Expired, the Zoho way. */
    public function displayStatus(): string
    {
        if (in_array($this->status, ['Draft', 'Sent'], true) && $this->expiry_date && $this->expiry_date->isPast()) {
            return 'Expired';
        }
        return $this->status;
    }
}
