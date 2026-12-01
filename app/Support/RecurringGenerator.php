<?php

namespace App\Support;

use App\Models\Bill;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\RecurringProfile;
use App\Models\Tax;
use Illuminate\Support\Carbon;

/**
 * Creates the real documents behind recurring profiles, the Zoho way:
 * each run makes one Draft invoice or bill (posted by the Poster rules,
 * so a draft posts nothing) or one Posted expense, dated on the
 * scheduled day, and then advances the profile schedule.
 */
class RecurringGenerator
{
    public static function isDue(RecurringProfile $profile, ?Carbon $today = null): bool
    {
        $today ??= now()->startOfDay();
        if ($profile->status !== 'Active') {
            return false;
        }
        if ($profile->next_run_on->gt($today)) {
            return false;
        }
        if ($profile->ends_on && $profile->next_run_on->gt($profile->ends_on)) {
            return false;
        }
        if ($profile->occurrences_limit !== null && (int) $profile->occurrences_done >= (int) $profile->occurrences_limit) {
            return false;
        }
        return true;
    }

    /** Generate every due document across all companies. Returns how many were created. */
    public static function generateAllDue(?Carbon $today = null): int
    {
        $today ??= now()->startOfDay();
        $count = 0;
        foreach (RecurringProfile::where('status', 'Active')->whereDate('next_run_on', '<=', $today->toDateString())->get() as $profile) {
            $guard = 0;
            while (self::isDue($profile, $today) && $guard++ < 100) {
                self::generateOnce($profile);
                $count++;
                $profile->refresh();
            }
            if ($profile->status === 'Active' && ! self::isDue($profile, $today) && $profile->next_run_on->lte($today)
                && (($profile->ends_on && $profile->next_run_on->gt($profile->ends_on))
                    || ($profile->occurrences_limit !== null && (int) $profile->occurrences_done >= (int) $profile->occurrences_limit))) {
                $profile->update(['status' => 'Stopped']);
            }
        }
        return $count;
    }

    /** Create one document for the profile's current next_run_on and advance the schedule. */
    public static function generateOnce(RecurringProfile $profile): string
    {
        $cid = (int) $profile->company_id;
        $date = $profile->next_run_on->toDateString();
        $number = match ($profile->type) {
            'bill' => self::makeBill($profile, $cid, $date),
            'expense' => self::makeExpense($profile, $cid, $date),
            default => self::makeInvoice($profile, $cid, $date),
        };

        $next = self::advance($profile);
        $done = (int) $profile->occurrences_done + 1;
        $stopped = ($profile->ends_on && $next->gt($profile->ends_on))
            || ($profile->occurrences_limit !== null && $done >= (int) $profile->occurrences_limit);
        $profile->update([
            'occurrences_done' => $done,
            'last_run_on' => $date,
            'last_document_number' => $number,
            'next_run_on' => $next->toDateString(),
            'status' => $stopped ? 'Stopped' : $profile->status,
        ]);
        return $number;
    }

    private static function advance(RecurringProfile $profile): Carbon
    {
        $date = $profile->next_run_on->copy();
        $every = max(1, (int) $profile->frequency_every);
        return match ($profile->frequency_unit) {
            'day' => $date->addDays($every),
            'week' => $date->addWeeks($every),
            'year' => $date->addYears($every),
            default => $date->addMonthsNoOverflow($every),
        };
    }

    private static function makeInvoice(RecurringProfile $profile, int $cid, string $date): string
    {
        $totals = DocumentCalculator::compute($profile->lineRows(), $profile->tax_mode, $cid);
        $number = DocumentCalculator::nextNumber(Invoice::class, 'INV', $cid);
        $invoice = Invoice::create([
            'company_id' => $cid, 'contact_id' => $profile->contact_id, 'number' => $number,
            'date' => $date, 'due_date' => $date,
            'tax_mode' => $profile->tax_mode, 'notes' => $profile->notes,
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => self::headerTaxId($totals), 'vat_rate' => self::headerTaxRate($totals),
            'status' => 'Draft',
        ]);
        $invoice->lines()->createMany($totals['lines']);
        Poster::invoice($invoice);
        return $number;
    }

    private static function makeBill(RecurringProfile $profile, int $cid, string $date): string
    {
        $totals = DocumentCalculator::compute($profile->lineRows(), $profile->tax_mode, $cid);
        $discountAmount = 0.0;
        if (($profile->discount_level ?? 'line') === 'transaction' && (float) $profile->discount_pct > 0) {
            $adjusted = DocumentCalculator::applyTransactionDiscount($totals, (float) $profile->discount_pct, (bool) $profile->discount_after_tax);
            $totals = array_merge($totals, $adjusted);
            $discountAmount = (float) $totals['discount_amount'];
        }
        $number = DocumentCalculator::nextNumber(Bill::class, 'BILL', $cid);
        $bill = Bill::create([
            'company_id' => $cid, 'contact_id' => $profile->contact_id, 'number' => $number,
            'date' => $date, 'due_date' => $date,
            'tax_mode' => $profile->tax_mode, 'notes' => $profile->notes,
            'discount_level' => $profile->discount_level ?? 'line', 'discount_pct' => $profile->discount_pct ?? 0,
            'discount_amount' => $discountAmount, 'discount_after_tax' => (bool) $profile->discount_after_tax,
            'net' => $totals['net'], 'vat_amount' => $totals['vat'], 'gross' => $totals['gross'],
            'tax_id' => self::headerTaxId($totals), 'vat_rate' => self::headerTaxRate($totals),
            'status' => 'Draft',
        ]);
        $bill->lines()->createMany($totals['lines']);
        Poster::bill($bill);
        return $number;
    }

    private static function makeExpense(RecurringProfile $profile, int $cid, string $date): string
    {
        $gross = (float) $profile->gross_amount;
        $tax = $profile->tax_id ? Tax::where('company_id', $cid)->find($profile->tax_id) : null;
        $rate = $tax ? (float) $tax->rate : 0.0;
        $net = $rate > 0 ? round($gross / (1 + $rate / 100), 2) : $gross;
        $number = 'EXP-'.(1043 + Expense::where('company_id', $cid)->count());
        $expense = Expense::create([
            'company_id' => $cid, 'number' => $number, 'paid_to' => $profile->paid_to ?: 'Unknown',
            'date' => $date, 'category' => $profile->category ?: 'Other',
            'net' => $net, 'vat_amount' => round($gross - $net, 2), 'tax_id' => $tax?->id,
            'gross' => $gross, 'status' => 'Posted',
        ]);
        Poster::expense($expense);
        return $number;
    }

    private static function headerTaxId(array $totals): ?int
    {
        $best = collect($totals['lines'])->sortByDesc('net_amount')->firstWhere('tax_id', '!=', null);
        return $best['tax_id'] ?? null;
    }

    private static function headerTaxRate(array $totals): float
    {
        $best = collect($totals['lines'])->sortByDesc('net_amount')->firstWhere('tax_id', '!=', null);
        return $best ? (float) $best['tax_rate'] : 0.0;
    }
}
