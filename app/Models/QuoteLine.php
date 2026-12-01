<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class QuoteLine extends Model
{
    protected $guarded = [];
    public function item() { return $this->belongsTo(Item::class); }
    public function tax() { return $this->belongsTo(Tax::class); }
    public function quote() { return $this->belongsTo(Quote::class); }
}
