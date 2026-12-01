<?php

namespace App\Support;

/**
 * Money display helpers.
 *
 * compact(): short form for dashboard cards, where a full figure can wrap to a
 * second line and break the card layout. Below 10,000 the full number is shown
 * (no decimals), from 10,000 up it becomes K form (13.8K, 250K) and from a
 * million up M form (1.2M). Detail pages and tables keep the exact figure;
 * this is only for summary cards.
 */
class Money
{
    public static function compact(float|int|null $value): string
    {
        $v = (float) ($value ?? 0);
        $sign = $v < 0 ? '-' : '';
        $abs = abs($v);
        if ($abs < 10000) {
            return $sign . number_format($abs);
        }
        if ($abs < 1000000) {
            return $sign . self::trimmed($abs / 1000) . 'K';
        }
        return $sign . self::trimmed($abs / 1000000) . 'M';
    }

    private static function trimmed(float $v): string
    {
        $s = number_format($v, 1);
        return str_ends_with($s, '.0') ? substr($s, 0, -2) : $s;
    }
}
