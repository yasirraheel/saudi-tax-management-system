<?php

namespace App\Support;

use App\Models\Tax;

/**
 * The Zoho Books document maths, server side (the form mirrors it live
 * in JavaScript, but these figures are the ones that get stored):
 *
 * Line amount = quantity x rate, less the line discount %.
 * Tax Exclusive: tax is added on top of the discounted line amount.
 * Tax Inclusive: the line amount already contains the tax, which is
 * split back out. Totals are the sum of the lines, with the tax
 * grouped per rate for the document tax summary.
 */
class DocumentCalculator
{
    /**
     * @param  array  $rows  Each row: description, quantity, rate, discount_pct, tax_id
     * @return array{lines: array, net: float, vat: float, gross: float, taxSummary: array}
     */
    public static function compute(array $rows, string $taxMode, int $companyId): array
    {
        $lines = [];
        $net = 0.0;
        $vat = 0.0;
        $summary = [];

        foreach (array_values($rows) as $i => $row) {
            $qty = (float) ($row['quantity'] ?? 1);
            $rate = (float) ($row['rate'] ?? 0);
            $disc = (float) ($row['discount_pct'] ?? 0);
            $tax = ! empty($row['tax_id']) ? Tax::where('company_id', $companyId)->find($row['tax_id']) : null;
            $taxRate = $tax ? (float) $tax->rate : 0.0;

            $base = $qty * $rate * (1 - $disc / 100);
            if ($taxMode === 'inclusive' && $taxRate > 0) {
                $lineNet = $base / (1 + $taxRate / 100);
                $lineTax = $base - $lineNet;
            } else {
                $lineNet = $base;
                $lineTax = $base * $taxRate / 100;
            }
            $lineNet = round($lineNet, 2);
            $lineTax = round($lineTax, 2);
            $lineTotal = round($lineNet + $lineTax, 2);

            $lines[] = [
                'item_id' => ! empty($row['item_id']) ? (int) $row['item_id'] : null,
                'description' => (string) ($row['description'] ?? ''),
                'quantity' => $qty,
                'rate' => $rate,
                'discount_pct' => $disc,
                'tax_id' => $tax?->id,
                'tax_rate' => $taxRate,
                'net_amount' => $lineNet,
                'tax_amount' => $lineTax,
                'total_amount' => $lineTotal,
                'sort' => $i,
            ];

            $net += $lineNet;
            $vat += $lineTax;
            $key = rtrim(rtrim(number_format($taxRate, 2, '.', ''), '0'), '.');
            $summary[$key] ??= ['rate' => $taxRate, 'name' => $tax?->name ?? 'No tax', 'taxable' => 0.0, 'tax' => 0.0];
            $summary[$key]['taxable'] += $lineNet;
            $summary[$key]['tax'] += $lineTax;
        }

        return [
            'lines' => $lines,
            'net' => round($net, 2),
            'vat' => round($vat, 2),
            'gross' => round($net + $vat, 2),
            'taxSummary' => array_values($summary),
        ];
    }

    /**
     * Bills can take one extra discount at transaction level.
     * Before tax it shrinks the taxable amount and the VAT with it;
     * after tax it only shrinks the payable total.
     *
     * @return array{net: float, vat: float, gross: float, discount_amount: float}
     */
    public static function applyTransactionDiscount(array $totals, float $pct, bool $afterTax): array
    {
        if ($pct <= 0) {
            return $totals + ['discount_amount' => 0.0];
        }
        if ($afterTax) {
            $discount = round($totals['gross'] * $pct / 100, 2);
            return ['net' => $totals['net'], 'vat' => $totals['vat'], 'gross' => round($totals['gross'] - $discount, 2), 'discount_amount' => $discount];
        }
        $discount = round($totals['net'] * $pct / 100, 2);
        $net = round($totals['net'] - $discount, 2);
        $vat = $totals['net'] > 0 ? round($totals['vat'] * $net / $totals['net'], 2) : 0.0;
        return ['net' => $net, 'vat' => $vat, 'gross' => round($net + $vat, 2), 'discount_amount' => $discount];
    }

    /** Next document number for a company, Zoho style: PREFIX-000001, keeping existing sequences going. */
    public static function nextNumber(string $modelClass, string $prefix, int $companyId): string
    {
        $max = 0;
        foreach ($modelClass::where('company_id', $companyId)->pluck('number') as $number) {
            if (preg_match('/(\d+)$/', (string) $number, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
        $next = $max + 1;
        // Fresh sequences start padded (INV-000001); an established sequence keeps its own width (BILL-331, BILL-332).
        return $prefix.'-'.($next >= 100 ? $next : str_pad((string) $next, 6, '0', STR_PAD_LEFT));
    }
}
