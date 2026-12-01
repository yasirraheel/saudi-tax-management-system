<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DeliveryChallanLine extends Model
{
    protected $guarded = [];
    public function item() { return $this->belongsTo(Item::class); }
    public function tax() { return $this->belongsTo(Tax::class); }
    public function challan() { return $this->belongsTo(DeliveryChallan::class, 'delivery_challan_id'); }
}
