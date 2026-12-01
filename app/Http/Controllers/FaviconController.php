<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;

class FaviconController extends Controller
{
    public function __invoke()
    {
        $path = SiteSetting::val('site_favicon');
        if ($path && is_file(public_path($path))) {
            return response()->file(public_path($path), ['Cache-Control' => 'public, max-age=86400']);
        }

        $name = trim((string) SiteSetting::val('platform_name', 'Mizan')) ?: 'Mizan';
        $words = preg_split('/\s+/', $name) ?: [];
        if (count($words) >= 2) {
            $initials = mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1));
        } else {
            $initials = mb_strtoupper(mb_substr($name, 0, 1));
        }
        $size = strlen($initials) > 1 ? 29 : 38;
        $y = 32 + (int) round($size * 0.36);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="#04E762"/><text x="32" y="' . $y . '" font-family="Trebuchet MS, Arial, sans-serif" font-size="' . $size . '" font-weight="bold" fill="#053523" text-anchor="middle">' . e($initials) . '</text></svg>';

        return response($svg, 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'public, max-age=86400']);
    }
}
