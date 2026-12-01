<?php

namespace App\Support;

use App\Models\Account;
use App\Models\BankAccount;

/**
 * The Saudi default chart of accounts, mirroring what Zoho Books sets
 * up for a Saudi organization. One source of truth, used by the
 * migration (existing companies), the provisioner (new signups) and
 * the seeder.
 */
class ChartDefaults
{
    /** [name, type, detail] */
    public const ACCOUNTS = [
        ['Petty Cash', 'Asset', 'Cash'],
        ['Undeposited Funds', 'Asset', 'Cash'],
        ['Accounts Receivable', 'Asset', 'Accounts Receivable'],
        ['Input VAT', 'Asset', 'Other Current Asset'],
        ['Accounts Payable', 'Liability', 'Accounts Payable'],
        ['Output VAT', 'Liability', 'Other Current Liability'],
        ['VAT Payable', 'Liability', 'Other Current Liability'],
        ['Owner Capital', 'Equity', 'Equity'],
        ['Sales', 'Income', 'Income'],
        ['General Income', 'Income', 'Income'],
        ['Other Income', 'Income', 'Other Income'],
        ['Interest Income', 'Income', 'Other Income'],
        ['Purchases', 'Expense', 'Cost of Goods Sold'],
        ['Office Supplies', 'Expense', 'Expense'],
        ['Rent', 'Expense', 'Expense'],
        ['Utilities', 'Expense', 'Expense'],
        ['Salaries and Wages', 'Expense', 'Expense'],
        ['Bank Charges', 'Expense', 'Expense'],
        ['Advertising', 'Expense', 'Expense'],
        ['General Expenses', 'Expense', 'Expense'],
    ];

    public static function seedFor(int $companyId): void
    {
        foreach (self::ACCOUNTS as [$name, $type, $detail]) {
            Account::firstOrCreate(
                ['company_id' => $companyId, 'name' => $name],
                ['type' => $type, 'detail' => $detail, 'is_system' => true]
            );
        }
    }

    /** The chart account a bank account posts to; created on first use. */
    public static function chartForBank(BankAccount $bank): Account
    {
        if ($bank->chart_account_id) {
            $existing = Account::find($bank->chart_account_id);
            if ($existing) {
                return $existing;
            }
        }
        if ($bank->bank_name === 'Petty Cash') {
            $account = Account::where('company_id', $bank->company_id)->where('name', 'Petty Cash')->first();
            if ($account) {
                $bank->update(['chart_account_id' => $account->id]);
                return $account;
            }
        }
        $account = Account::firstOrCreate(
            ['company_id' => $bank->company_id, 'name' => $bank->bank_name],
            ['type' => $bank->type === 'Credit Card' ? 'Liability' : 'Asset', 'detail' => $bank->type, 'is_system' => false]
        );
        $bank->update(['chart_account_id' => $account->id]);
        return $account;
    }
}
