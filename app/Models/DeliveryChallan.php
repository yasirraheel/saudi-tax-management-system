<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DeliveryChallan extends Model
{
    protected $table = 'delivery_challans';
    protected $guarded = [];
    protected $casts = ['date' => 'date'];
    public function contact() { return $this->belongsTo(Contact::class); }
    public function company() { return $this->belongsTo(Company::class); }
    public function tax() { return $this->belongsTo(Tax::class); }
    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function lines() { return $this->hasMany(DeliveryChallanLine::class)->orderBy('sort'); }
}
