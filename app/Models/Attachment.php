<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attachment extends Model
{
    protected $guarded = [];
    protected $casts = ['size' => 'integer'];

    public function scopeForDocument($query, string $type, int $id)
    {
        return $query->where('attachable_type', $type)->where('attachable_id', $id);
    }

    public function sizeLabel(): string
    {
        if ($this->size >= 1048576) {
            return number_format($this->size / 1048576, 1) . ' MB';
        }
        if ($this->size >= 1024) {
            return number_format($this->size / 1024, 1) . ' KB';
        }
        return $this->size . ' B';
    }
}
