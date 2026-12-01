<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\CreditNote;
use App\Models\DeliveryChallan;
use App\Models\Invoice;
use App\Models\Quote;
use App\Models\VendorCredit;
use Illuminate\Http\Request;

/**
 * Base for the mobile API. The Android app talks JSON only; every response is
 * shaped here so the app never has to guess field names. Company scope always
 * comes from the Sanctum token's user, never from a request parameter.
 */
abstract class ApiController extends Controller
{
    protected function cid(Request $request): int
    {
        return (int) $request->user()->company_id;
    }

    protected function company(Request $request)
    {
        return $request->user()->company;
    }

    protected function linesOf($doc): array
    {
        return $doc->lines->map(fn ($l) => [
            'id' => $l->id, 'item_id' => $l->item_id, 'item' => $l->item->name ?? null,
            'description' => $l->description, 'quantity' => (float) $l->quantity, 'rate' => (float) $l->rate,
            'discount_pct' => (float) $l->discount_pct, 'tax_id' => $l->tax_id, 'tax_rate' => (float) $l->tax_rate,
            'tax_name' => $l->tax->name ?? null, 'net' => (float) $l->net_amount, 'tax' => (float) $l->tax_amount,
            'total' => (float) $l->total_amount,
        ])->all();
    }

    protected function docArray($doc, bool $detail = false): array
    {
        $out = [
            'id' => $doc->id, 'number' => $doc->number,
            'contact_id' => $doc->contact_id, 'contact' => $doc->contact->name ?? null,
            'date' => $doc->date?->format('Y-m-d'), 'due_date' => $doc->due_date?->format('Y-m-d'),
            'status' => $doc->status, 'net' => (float) $doc->net, 'vat' => (float) $doc->vat_amount,
            'gross' => (float) $doc->gross, 'notes' => $doc->notes,
        ];
        if (method_exists($doc, 'balanceDue')) {
            $out['balance_due'] = $doc->balanceDue();
            $out['amount_paid'] = (float) $doc->amount_paid;
            $out['credit_applied'] = (float) $doc->credit_applied;
        }
        if ($doc instanceof Invoice || $doc instanceof CreditNote) {
            $out['fatoora'] = $doc->fatoora_uuid ? [
                'uuid' => $doc->fatoora_uuid, 'icv' => $doc->fatoora_icv, 'hash' => $doc->fatoora_hash,
                'status' => $doc->fatoora_status, 'qr' => $doc->fatoora_qr,
            ] : null;
            $out['transaction_type'] = $doc->transaction_type;
        }
        if ($doc instanceof Invoice) {
            $out['invoice_kind'] = $doc->invoice_kind;
            $out['tax_mode'] = $doc->tax_mode;
        }
        if ($doc instanceof Bill) {
            $out['tax_mode'] = $doc->tax_mode;
            $out['discount_level'] = $doc->discount_level;
            $out['discount_pct'] = (float) $doc->discount_pct;
            $out['discount_amount'] = (float) $doc->discount_amount;
            $out['discount_after_tax'] = (bool) $doc->discount_after_tax;
        }
        if ($doc instanceof CreditNote || $doc instanceof VendorCredit) {
            $out['reason'] = $doc->reason;
            $out['balance'] = $doc->balance();
            $out['invoice_id'] = $doc->invoice_id;
            $out['invoice_number'] = $doc->invoice->number ?? null;
        }
        if ($doc instanceof Quote) {
            $out['display_status'] = $doc->displayStatus();
            $out['expiry_date'] = $doc->expiry_date?->format('Y-m-d');
            $out['reference'] = $doc->reference;
            $out['invoice_number'] = $doc->invoice->number ?? null;
            $out['tax_mode'] = $doc->tax_mode;
        }
        if ($doc instanceof DeliveryChallan) {
            $out['reference'] = $doc->reference;
            $out['invoice_number'] = $doc->invoice->number ?? null;
            $out['tax_mode'] = $doc->tax_mode;
        }
        if ($detail) {
            $out['lines'] = $this->linesOf($doc);
        }
        return $out;
    }

    /** Submitted line rows from a JSON body, minus empty ones. Null when nothing real was sent. */
    protected function lineRows(Request $request): ?array
    {
        $rows = collect($request->input('lines', []))->filter(function ($row) {
            return ! empty($row['item_id']) || trim((string) ($row['description'] ?? '')) !== '' || (float) ($row['rate'] ?? 0) > 0;
        })->values()->all();
        return $rows === [] ? null : $rows;
    }

    protected function headerTaxId(array $totals): ?int
    {
        $best = collect($totals['lines'])->sortByDesc('net_amount')->firstWhere('tax_id', '!=', null);
        return $best['tax_id'] ?? null;
    }

    protected function headerTaxRate(array $totals): float
    {
        $best = collect($totals['lines'])->sortByDesc('net_amount')->firstWhere('tax_id', '!=', null);
        return $best ? (float) $best['tax_rate'] : 0.0;
    }
}
