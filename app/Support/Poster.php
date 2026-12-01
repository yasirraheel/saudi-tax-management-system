<?php

namespace App\Support;

use App\Models\Account;
use App\Models\Bill;
use App\Models\CreditNote;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Payment;
use App\Models\VatReturn;
use App\Models\VendorCredit;

/**
 * The double entry engine. Every document posts one balanced journal
 * entry; editing a document reposts it, deleting removes it. Drafts
 * never post. This is the Zoho way: the screens are friendly, the
 * ledger underneath is strict.
 */
class Poster
{
    public static function account(int $companyId, string $name): Account
    {
        return Account::where('company_id', $companyId)->where('name', $name)->firstOrFail();
    }

    /** An expense category is an expense account; created on first use, matched case-insensitively. */
    public static function expenseAccount(int $companyId, string $category): Account
    {
        $found = Account::where('company_id', $companyId)->get()
            ->first(fn ($a) => strtolower($a->name) === strtolower($category));
        return $found ?? Account::create([
            'company_id' => $companyId, 'name' => $category, 'type' => 'Expense', 'detail' => 'Expense', 'is_system' => false,
        ]);
    }

    public static function unpost(string $source, int $sourceId): void
    {
        JournalEntry::where('source', $source)->where('source_id', $sourceId)->delete();
    }

    /** Post (or re-post) a balanced manual entry for a non-document source, e.g. a tax payment. Lines: [Account, debit, credit]. */
    public static function manual(int $companyId, string $date, string $notes, array $lines, string $source, int $sourceId): void
    {
        self::replace($companyId, $source, $sourceId, $date, $notes, $lines);
    }

    /** Replace the entry for a source document with a fresh balanced one. Lines: [Account, debit, credit]. */
    private static function replace(int $companyId, string $source, int $sourceId, string $date, string $notes, array $lines): void
    {
        self::unpost($source, $sourceId);
        $lines = array_values(array_filter($lines, fn ($l) => round($l[1] + $l[2], 2) > 0));
        if ($lines === []) {
            return;
        }
        $entry = JournalEntry::create([
            'company_id' => $companyId,
            'number' => DocumentCalculator::nextNumber(JournalEntry::class, 'JV', $companyId),
            'date' => $date, 'source' => $source, 'source_id' => $sourceId, 'notes' => $notes,
        ]);
        foreach ($lines as [$account, $debit, $credit]) {
            JournalLine::create([
                'journal_entry_id' => $entry->id, 'account_id' => $account->id,
                'debit' => round($debit, 2), 'credit' => round($credit, 2), 'description' => $notes,
            ]);
        }
    }

    public static function invoice(Invoice $invoice): void
    {
        if ($invoice->status === 'Draft') {
            self::unpost('invoice', $invoice->id);
            return;
        }
        $c = $invoice->company_id;
        self::replace($c, 'invoice', $invoice->id, $invoice->date, 'Invoice '.$invoice->number, [
            [self::account($c, 'Accounts Receivable'), $invoice->gross, 0],
            [self::account($c, 'Sales'), 0, $invoice->net],
            [self::account($c, 'Output VAT'), 0, $invoice->vat_amount],
        ]);
    }

    public static function bill(Bill $bill): void
    {
        if ($bill->status === 'Draft') {
            self::unpost('bill', $bill->id);
            return;
        }
        $c = $bill->company_id;
        self::replace($c, 'bill', $bill->id, $bill->date, 'Bill '.$bill->number, [
            [self::account($c, 'Purchases'), $bill->net, 0],
            [self::account($c, 'Input VAT'), $bill->vat_amount, 0],
            [self::account($c, 'Accounts Payable'), 0, $bill->gross],
        ]);
    }

    public static function expense(Expense $expense): void
    {
        $c = $expense->company_id;
        $money = $expense->bankAccount
            ? ChartDefaults::chartForBank($expense->bankAccount)
            : self::account($c, 'Petty Cash');
        $expenseLines = $expense->lines()->get();
        if ($expenseLines->count()) {
            $rows = [];
            foreach ($expenseLines as $l) {
                $acc = $l->account_id ? Account::find($l->account_id) : null;
                $rows[] = [$acc ?? self::expenseAccount($c, $expense->category), (float) $l->net_amount, 0];
            }
            $rows[] = [self::account($c, 'Input VAT'), (float) $expense->vat_amount, 0];
            $rows[] = [$money, 0, (float) $expense->gross];
            self::replace($c, 'expense', $expense->id, $expense->date, 'Expense '.$expense->number.' · '.$expense->paid_to, $rows);
            return;
        }
        $main = $expense->account_id ? Account::find($expense->account_id) : null;
        self::replace($c, 'expense', $expense->id, $expense->date, 'Expense '.$expense->number.' · '.$expense->paid_to, [
            [$main ?? self::expenseAccount($c, $expense->category), $expense->net, 0],
            [self::account($c, 'Input VAT'), $expense->vat_amount, 0],
            [$money, 0, $expense->gross],
        ]);
    }

    public static function payment(Payment $payment): void
    {
        $c = $payment->company_id;
        $money = $payment->bankAccount
            ? ChartDefaults::chartForBank($payment->bankAccount)
            : self::account($c, 'Petty Cash');
        $label = $payment->invoice?->number ?? $payment->bill?->number ?? ('Payment #'.$payment->id);
        if ($payment->type === 'received') {
            $charges = round((float) ($payment->bank_charges ?? 0), 2);
            $lines = [
                [$money, (float) $payment->amount - $charges, 0],
                [self::account($c, 'Accounts Receivable'), 0, $payment->amount],
            ];
            if ($charges > 0) {
                $lines[] = [self::expenseAccount($c, 'Bank Charges'), $charges, 0];
            }
        } else {
            $lines = [
                [self::account($c, 'Accounts Payable'), $payment->amount, 0],
                [$money, 0, $payment->amount],
            ];
        }
        self::replace($c, 'payment', $payment->id, $payment->date, 'Payment for '.$label, $lines);
    }

    /**
     * Filing a VAT return settles the period: output VAT and input VAT
     * clear into VAT Payable for the net amount. A credit balance
     * (input above output) sits in VAT Payable as a debit, carried
     * forward to the next period.
     */
    public static function vatReturn(VatReturn $return): void
    {
        $c = $return->company_id;
        $net = (float) $return->net_due;
        $lines = [
            [self::account($c, 'Output VAT'), (float) $return->output_vat, 0],
            [self::account($c, 'Input VAT'), 0, (float) $return->input_vat],
        ];
        if ($net > 0) {
            $lines[] = [self::account($c, 'VAT Payable'), 0, $net];
        } elseif ($net < 0) {
            $lines[] = [self::account($c, 'VAT Payable'), -$net, 0];
        }
        self::replace($c, 'vat_return', $return->id, $return->period_end?->toDateString() ?? now()->toDateString(), 'VAT return '.$return->period.' filed', $lines);
    }

    public static function creditNote(CreditNote $note): void
    {
        $c = $note->company_id;
        self::replace($c, 'credit_note', $note->id, $note->date, 'Credit note '.$note->number, [
            [self::account($c, 'Sales'), $note->net, 0],
            [self::account($c, 'Output VAT'), $note->vat_amount, 0],
            [self::account($c, 'Accounts Receivable'), 0, $note->gross],
        ]);
    }

    public static function vendorCredit(VendorCredit $credit): void
    {
        $c = $credit->company_id;
        self::replace($c, 'vendor_credit', $credit->id, $credit->date, 'Vendor credit '.$credit->number, [
            [self::account($c, 'Accounts Payable'), $credit->gross, 0],
            [self::account($c, 'Purchases'), 0, $credit->net],
            [self::account($c, 'Input VAT'), 0, $credit->vat_amount],
        ]);
    }
}
