<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by'); }

    public function typeLabel(): string
    {
        $ext = strtolower(pathinfo($this->original_name, PATHINFO_EXTENSION));
        return match (true) {
            in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']) => 'Images',
            $ext === 'pdf' => 'PDF',
            in_array($ext, ['doc', 'docx', 'odt', 'txt']) => 'Docs',
            in_array($ext, ['xls', 'xlsx', 'csv', 'ods']) => 'Sheets',
            default => 'Other',
        };
    }
}
