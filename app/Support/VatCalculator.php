<?php

namespace App\Support;

use App\Models\Bill;
use App\Models\CreditNote;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Tax;
use App\Models\VendorCredit;

/**
 * The ZATCA VAT return, computed from the documents of a period the
 * way Zoho Books builds it: sales and purchases grouped by tax
 * category into the 16 boxes, credit notes and vendor credits shown
 * as adjustments inside their box, and every box open to a manual
 * adjustment on top. Net VAT due (box 16) is output less input plus
 * corrections from a previous period (box 15).
 */
class VatCalculator
{
    public const BOX_LABELS = [
        1 => 'Standard rated sales (15%)',
        2 => 'Sales to customers registered in other GCC states',
        3 => 'Zero rated domestic sales',
        4 => 'Exports',
        5 => 'Exempt sales',
        6 => 'Total sales',
        7 => 'Standard rated domestic purchases (15%)',
        8 => 'Imports subject to VAT paid at customs',
        9 => 'Imports subject to VAT through the reverse charge mechanism',
        10 => 'Zero rated purchases',
        11 => 'Exempt purchases',
        12 => 'Total purchases',
        13 => 'Total output VAT',
        14 => 'Total input VAT',
        15 => 'Corrections from previous period',
        16 => 'Net VAT due',
    ];

    /** Boxes a manual amount adjustment can be applied to. */
    public const ADJUSTABLE = [1, 2, 3, 4, 5, 7, 8, 9, 10, 11];

    private static function categoryOf($line): string
    {
        $category = $line->tax?->category;
        if ($category) {
            return $category;
        }
        return (float) $line->tax_rate > 0 ? 'standard' : 'zero';
    }

    /** Sum net and tax per category for a set of document lines. */
    private static function byCategory(iterable $lines): array
    {
        $out = ['standard' => [0.0, 0.0], 'zero' => [0.0, 0.0], 'exempt' => [0.0, 0.0]];
        foreach ($lines as $line) {
            $cat = self::categoryOf($line);
            if (! isset($out[$cat])) {
                $out[$cat] = [0.0, 0.0];
            }
            $out[$cat][0] += (float) $line->net_amount;
            $out[$cat][1] += (float) $line->tax_amount;
        }
        return $out;
    }

    public static function boxes(int $cid, string $start, string $end, array $adjustments = [], float $corrections = 0.0): array
    {
        $inPeriod = fn ($q) => $q->whereDate('date', '>=', $start)->whereDate('date', '<=', $end);

        // Sales: invoice lines, credit note lines as negative adjustments.
        $invoiceLines = Invoice::where('company_id', $cid)->where('status', '!=', 'Draft')->tap($inPeriod)
            ->with('lines.tax')->get()->flatMap->lines;
        $creditLines = CreditNote::where('company_id', $cid)->tap($inPeriod)
            ->with('lines.tax')->get()->flatMap->lines;
        $sales = self::byCategory($invoiceLines);
        $credits = self::byCategory($creditLines);

        // Purchases: bill lines (scaled when a before-tax transaction
        // discount shrank the header), expenses by their single tax,
        // vendor credit lines as negative adjustments.
        $billLines = collect();
        $bills = Bill::where('company_id', $cid)->where('status', '!=', 'Draft')->tap($inPeriod)->with('lines.tax')->get();
        foreach ($bills as $bill) {
            $linesNet = (float) $bill->lines->sum('net_amount');
            $scale = 1.0;
            if ($bill->discount_level === 'transaction' && (float) $bill->discount_amount > 0 && empty($bill->discount_after_tax) && $linesNet > 0) {
                $scale = (float) $bill->net / $linesNet;
            }
            foreach ($bill->lines as $line) {
                $line->net_amount = (float) $line->net_amount * $scale;
                $line->tax_amount = (float) $line->tax_amount * $scale;
                $billLines->push($line);
            }
        }
        $purchases = self::byCategory($billLines);
        $expenses = Expense::where('company_id', $cid)->tap($inPeriod)->with('tax')->get();
        foreach ($expenses as $expense) {
            $cat = $expense->tax?->category ?? ((float) $expense->vat_amount > 0 ? 'standard' : 'zero');
            if (! isset($purchases[$cat])) {
                $purchases[$cat] = [0.0, 0.0];
            }
            $purchases[$cat][0] += (float) $expense->net;
            $purchases[$cat][1] += (float) $expense->vat_amount;
        }
        $vendorLines = VendorCredit::where('company_id', $cid)->tap($inPeriod)
            ->with('lines.tax')->get()->flatMap->lines;
        $vendorCredits = self::byCategory($vendorLines);

        $defaultRate = (float) (Tax::where('company_id', $cid)->where('is_default', true)->value('rate') ?? 15);

        $make = function (int $num, float $amount, float $docAdj, float $vat) use ($adjustments, $defaultRate) {
            $manual = (float) ($adjustments[$num] ?? 0);
            $rated = in_array($num, [1, 2, 7, 8, 9], true);
            $manualVat = $rated ? round($manual * $defaultRate / 100, 2) : 0.0;
            return [
                'num' => $num, 'label' => self::BOX_LABELS[$num],
                'amount' => round($amount, 2), 'doc_adj' => round($docAdj, 2), 'manual_adj' => $manual,
                'total' => round($amount + $docAdj + $manual, 2),
                'vat' => round($vat + $manualVat, 2),
            ];
        };

        $boxes = [];
        $boxes[1] = $make(1, $sales['standard'][0], -$credits['standard'][0], $sales['standard'][1] - $credits['standard'][1]);
        $boxes[2] = $make(2, 0, 0, 0);
        $boxes[3] = $make(3, $sales['zero'][0], -$credits['zero'][0], 0);
        $boxes[4] = $make(4, 0, 0, 0);
        $boxes[5] = $make(5, $sales['exempt'][0], -$credits['exempt'][0], 0);
        $boxes[7] = $make(7, $purchases['standard'][0], -$vendorCredits['standard'][0], $purchases['standard'][1] - $vendorCredits['standard'][1]);
        $boxes[8] = $make(8, 0, 0, 0);
        $boxes[9] = $make(9, 0, 0, 0);
        $boxes[10] = $make(10, $purchases['zero'][0], -$vendorCredits['zero'][0], 0);
        $boxes[11] = $make(11, $purchases['exempt'][0], -$vendorCredits['exempt'][0], 0);

        $salesTotal = array_sum(array_map(fn ($n) => $boxes[$n]['total'], [1, 2, 3, 4, 5]));
        $salesVat = array_sum(array_map(fn ($n) => $boxes[$n]['vat'], [1, 2, 3, 4, 5]));
        $purchTotal = array_sum(array_map(fn ($n) => $boxes[$n]['total'], [7, 8, 9, 10, 11]));
        $purchVat = array_sum(array_map(fn ($n) => $boxes[$n]['vat'], [7, 8, 9, 10, 11]));

        $boxes[6] = ['num' => 6, 'label' => self::BOX_LABELS[6], 'amount' => round($salesTotal, 2), 'doc_adj' => 0.0, 'manual_adj' => 0.0, 'total' => round($salesTotal, 2), 'vat' => round($salesVat, 2)];
        $boxes[12] = ['num' => 12, 'label' => self::BOX_LABELS[12], 'amount' => round($purchTotal, 2), 'doc_adj' => 0.0, 'manual_adj' => 0.0, 'total' => round($purchTotal, 2), 'vat' => round($purchVat, 2)];
        $boxes[13] = ['num' => 13, 'label' => self::BOX_LABELS[13], 'amount' => 0.0, 'doc_adj' => 0.0, 'manual_adj' => 0.0, 'total' => 0.0, 'vat' => round($salesVat, 2)];
        $boxes[14] = ['num' => 14, 'label' => self::BOX_LABELS[14], 'amount' => 0.0, 'doc_adj' => 0.0, 'manual_adj' => 0.0, 'total' => 0.0, 'vat' => round($purchVat, 2)];
        $boxes[15] = ['num' => 15, 'label' => self::BOX_LABELS[15], 'amount' => 0.0, 'doc_adj' => 0.0, 'manual_adj' => 0.0, 'total' => 0.0, 'vat' => round($corrections, 2)];
        $net = round($salesVat - $purchVat + $corrections, 2);
        $boxes[16] = ['num' => 16, 'label' => self::BOX_LABELS[16], 'amount' => 0.0, 'doc_adj' => 0.0, 'manual_adj' => 0.0, 'total' => 0.0, 'vat' => $net];

        ksort($boxes);
        return [
            'boxes' => $boxes,
            'output_vat' => round($salesVat, 2),
            'input_vat' => round($purchVat, 2),
            'net_due' => $net,
        ];
    }

    /** Documents behind a period, for the return's audit table. */
    public static function documents(int $cid, string $start, string $end): array
    {
        $inPeriod = fn ($q) => $q->whereDate('date', '>=', $start)->whereDate('date', '<=', $end);
        $docs = collect();
        foreach (Invoice::with('contact')->where('company_id', $cid)->where('status', '!=', 'Draft')->tap($inPeriod)->get() as $i) {
            $docs->push(['type' => 'Invoice', 'number' => $i->number, 'date' => $i->date, 'party' => $i->contact->name ?? '', 'net' => (float) $i->net, 'vat' => (float) $i->vat_amount]);
        }
        foreach (CreditNote::with('contact')->where('company_id', $cid)->tap($inPeriod)->get() as $n) {
            $docs->push(['type' => 'Credit note', 'number' => $n->number, 'date' => $n->date, 'party' => $n->contact->name ?? '', 'net' => -(float) $n->net, 'vat' => -(float) $n->vat_amount]);
        }
        foreach (Bill::with('contact')->where('company_id', $cid)->where('status', '!=', 'Draft')->tap($inPeriod)->get() as $b) {
            $docs->push(['type' => 'Bill', 'number' => $b->number, 'date' => $b->date, 'party' => $b->contact->name ?? '', 'net' => (float) $b->net, 'vat' => -(float) $b->vat_amount]);
        }
        foreach (VendorCredit::with('contact')->where('company_id', $cid)->tap($inPeriod)->get() as $v) {
            $docs->push(['type' => 'Vendor credit', 'number' => $v->number, 'date' => $v->date, 'party' => $v->contact->name ?? '', 'net' => -(float) $v->net, 'vat' => (float) $v->vat_amount]);
        }
        foreach (Expense::where('company_id', $cid)->tap($inPeriod)->get() as $e) {
            $docs->push(['type' => 'Expense', 'number' => $e->number, 'date' => $e->date, 'party' => $e->paid_to, 'net' => (float) $e->net, 'vat' => -(float) $e->vat_amount]);
        }
        return $docs->sortBy('date')->values()->all();
    }
}
