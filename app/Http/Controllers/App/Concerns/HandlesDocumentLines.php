<?php

namespace App\Http\Controllers\App\Concerns;

use App\Models\Item;
use App\Models\Tax;
use Illuminate\Http\Request;

/** Shared line-row handling for document controllers (quotes, challans, recurring). */
trait HandlesDocumentLines
{
    private function taxes(int $cid)
    {
        return Tax::where('company_id', $cid)->where('is_active', true)->orderByDesc('is_default')->get();
    }

    private function items(int $cid)
    {
        return Item::where('company_id', $cid)->where('is_active', true)->orderBy('name')->get();
    }

    /** The submitted line rows, minus completely empty ones. Null when nothing real was entered. */
    private function lineRows(Request $request): ?array
    {
        $rows = collect($request->input('lines', []))->filter(function ($row) {
            return ! empty($row['item_id']) || trim((string) ($row['description'] ?? '')) !== '' || (float) ($row['rate'] ?? 0) > 0;
        })->values()->all();
        return $rows === [] ? null : $rows;
    }

    private function headerTaxId(array $totals): ?int
    {
        $best = collect($totals['lines'])->sortByDesc('net_amount')->firstWhere('tax_id', '!=', null);
        return $best['tax_id'] ?? null;
    }

    private function headerTaxRate(array $totals): float
    {
        $best = collect($totals['lines'])->sortByDesc('net_amount')->firstWhere('tax_id', '!=', null);
        return $best ? (float) $best['tax_rate'] : 0.0;
    }

    /** Rows in the plain shape DocumentCalculator and the line stores expect. */
    private function plainRows($lines): array
    {
        return $lines->map(fn ($l) => [
            'item_id' => $l->item_id, 'description' => $l->description, 'quantity' => (float) $l->quantity,
            'rate' => (float) $l->rate, 'discount_pct' => (float) $l->discount_pct, 'tax_id' => $l->tax_id,
        ])->all();
    }
}
