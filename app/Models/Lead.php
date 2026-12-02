<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    /** Pipeline stages, in order. */
    public const STATUSES = [
        'new' => 'New',
        'contacted' => 'Contacted',
        'replied' => 'Replied',
        'interested' => 'Interested',
        'deal_done' => 'Deal Done',
        'not_interested' => 'Not Interested',
        'invalid' => 'Invalid Number',
    ];

    protected $fillable = [
        'business_name', 'category', 'city', 'phone', 'email', 'website', 'address',
        'description', 'services',
        'rating', 'reviews_count', 'maps_url', 'source', 'status', 'notes',
        'contacted_at', 'follow_up_at',
    ];

    protected $casts = [
        'rating' => 'float',
        'reviews_count' => 'integer',
        'contacted_at' => 'date',
        'follow_up_at' => 'date',
    ];

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    /** wa.me link for the lead's number (Saudi numbers normalized to 966). */
    public function whatsappUrl(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->phone);
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '966' . substr($digits, 1);
        } elseif (str_starts_with($digits, '5') && strlen($digits) === 9) {
            $digits = '966' . $digits;
        }
        return 'https://wa.me/' . $digits;
    }
}
