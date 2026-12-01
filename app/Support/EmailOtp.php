<?php

namespace App\Support;

use App\Models\EmailOtp as OtpRow;
use Illuminate\Support\Facades\Hash;

/** Issues and checks 6-digit email codes. Codes live 10 minutes, 5 tries max. */
class EmailOtp
{
    public static function issue(string $email, string $purpose = 'register'): string
    {
        $code = (string) random_int(100000, 999999);
        OtpRow::where('email', $email)->where('purpose', $purpose)->whereNull('used_at')
            ->update(['used_at' => now()]);
        OtpRow::create([
            'email' => $email,
            'code_hash' => Hash::make($code),
            'purpose' => $purpose,
            'expires_at' => now()->addMinutes(10),
        ]);
        return $code;
    }

    public static function verify(string $email, string $code, string $purpose = 'register'): bool
    {
        $row = OtpRow::where('email', $email)->where('purpose', $purpose)->whereNull('used_at')
            ->orderByDesc('id')->first();
        if (! $row || $row->expires_at->isPast() || $row->attempts >= 5) {
            return false;
        }
        if (! Hash::check($code, $row->code_hash)) {
            $row->increment('attempts');
            return false;
        }
        $row->update(['used_at' => now()]);
        return true;
    }
}
