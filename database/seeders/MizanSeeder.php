<?php

namespace Database\Seeders;

use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Bill;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\Plan;
use App\Models\SiteSetting;
use App\Models\Tax;
use App\Models\User;
use App\Models\VatReturn;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MizanSeeder extends Seeder
{
    public function run(): void
    {
        $starter = Plan::create(['name' => 'Starter', 'price' => 39, 'companies_limit' => 1, 'users_limit' => 2, 'scans_quota' => 20, 'features' => json_encode(['Invoices, bills, expenses', 'VAT return preparation', 'Core reports'])]);
        $pro = Plan::create(['name' => 'Professional', 'price' => 69, 'companies_limit' => 3, 'users_limit' => 5, 'scans_quota' => 100, 'features' => json_encode(['Everything in Starter', 'Bank reconciliation', 'CSV import, recurring entries', 'Invoice scanning quota'])]);
        Plan::create(['name' => 'Accountant', 'price' => 149, 'companies_limit' => 999, 'users_limit' => 999, 'scans_quota' => 500, 'features' => json_encode(['Everything in Professional', 'Client review queues', 'Team roles, audit trail'])]);

        $alNoor = Company::create(['name' => 'Al Noor Trading LLC', 'vat_number' => '300112223300003', 'city' => 'Riyadh', 'plan_id' => $pro->id, 'status' => 'Active']);
        $jeddah = Company::create(['name' => 'Jeddah Foods Group', 'vat_number' => '300155443300003', 'city' => 'Jeddah', 'plan_id' => $starter->id, 'status' => 'Active']);

        User::create(['name' => 'Platform Admin', 'email' => 'admin@mizan.sa', 'password' => Hash::make('password'), 'role' => 'Super Admin']);
        User::create(['name' => 'Ahmed Al Noor', 'email' => 'ahmed@alnoor.sa', 'password' => Hash::make('password'), 'company_id' => $alNoor->id, 'role' => 'Owner']);
        User::create(['name' => 'Fatima Zahra', 'email' => 'fatima@alnoor.sa', 'password' => Hash::make('password'), 'company_id' => $alNoor->id, 'role' => 'Accountant']);
        User::create(['name' => 'Sara Khan', 'email' => 'sara@jeddahfoods.sa', 'password' => Hash::make('password'), 'company_id' => $jeddah->id, 'role' => 'Owner']);

        $riyadh = Contact::create(['company_id' => $alNoor->id, 'name' => 'Riyadh Retail Co', 'type' => 'Customer', 'vat_number' => '300122345600003', 'email' => 'accounts@riyadhretail.sa']);
        $gulf = Contact::create(['company_id' => $alNoor->id, 'name' => 'Gulf Supplies', 'type' => 'Supplier', 'vat_number' => '300198765400003', 'email' => 'sales@gulfsupplies.sa']);
        Contact::create(['company_id' => $alNoor->id, 'name' => 'Jeddah Foods Group', 'type' => 'Customer', 'vat_number' => '300155443300003', 'email' => 'finance@jeddahfoods.sa']);
        $stc = Contact::create(['company_id' => $alNoor->id, 'name' => 'Saudi Telecom', 'type' => 'Supplier', 'vat_number' => '300100200300003', 'email' => 'billing@stc.sa']);

        // Demo fixture: sales 20,000 + VAT 3,000 = 23,000. Purchases 12,000 + VAT 1,800 = 13,800. Net VAT due 1,200.
        $alNoorVat = Tax::create(['company_id' => $alNoor->id, 'name' => 'VAT 15%', 'rate' => 15, 'category' => 'standard', 'is_default' => true]);
        Tax::create(['company_id' => $alNoor->id, 'name' => 'Zero rated', 'rate' => 0, 'category' => 'zero']);
        Tax::create(['company_id' => $alNoor->id, 'name' => 'Exempt', 'rate' => 0, 'category' => 'exempt']);
        Tax::create(['company_id' => $jeddah->id, 'name' => 'VAT 15%', 'rate' => 15, 'category' => 'standard', 'is_default' => true]);
        Tax::create(['company_id' => $jeddah->id, 'name' => 'Zero rated', 'rate' => 0, 'category' => 'zero']);
        Tax::create(['company_id' => $jeddah->id, 'name' => 'Exempt', 'rate' => 0, 'category' => 'exempt']);

        Invoice::create(['company_id' => $alNoor->id, 'contact_id' => $riyadh->id, 'number' => 'INV-2087', 'date' => '2026-09-28', 'net' => 20000, 'vat_rate' => 15, 'tax_id' => $alNoorVat->id, 'vat_amount' => 3000, 'gross' => 23000, 'status' => 'Draft']);
        Invoice::create(['company_id' => $alNoor->id, 'contact_id' => $riyadh->id, 'number' => 'INV-2086', 'date' => '2026-09-21', 'net' => 8400, 'vat_rate' => 15, 'tax_id' => $alNoorVat->id, 'vat_amount' => 1260, 'gross' => 9660, 'status' => 'Ready to post']);
        Bill::create(['company_id' => $alNoor->id, 'contact_id' => $gulf->id, 'number' => 'BILL-331', 'date' => '2026-09-25', 'net' => 12000, 'vat_rate' => 15, 'tax_id' => $alNoorVat->id, 'vat_amount' => 1800, 'gross' => 13800, 'status' => 'Ready to post']);
        Bill::create(['company_id' => $alNoor->id, 'contact_id' => $stc->id, 'number' => 'BILL-330', 'date' => '2026-09-18', 'net' => 2400, 'vat_rate' => 15, 'tax_id' => $alNoorVat->id, 'vat_amount' => 360, 'gross' => 2760, 'status' => 'Posted']);
        Expense::create(['company_id' => $alNoor->id, 'number' => 'EXP-1042', 'paid_to' => 'Saudi Telecom', 'date' => '2026-09-27', 'category' => 'Utilities', 'tax_id' => $alNoorVat->id, 'net' => 1000, 'vat_amount' => 150, 'gross' => 1150, 'status' => 'VAT check']);
        Expense::create(['company_id' => $alNoor->id, 'number' => 'EXP-1041', 'paid_to' => 'Office Depot KSA', 'date' => '2026-09-20', 'category' => 'Office supplies', 'tax_id' => $alNoorVat->id, 'net' => 640, 'vat_amount' => 96, 'gross' => 736, 'status' => 'Posted']);

        $account = BankAccount::create(['company_id' => $alNoor->id, 'bank_name' => 'Al Rajhi Bank', 'account_last4' => '4417', 'balance' => 184250]);
        BankTransaction::create(['bank_account_id' => $account->id, 'date' => '2026-09-29', 'description' => 'Transfer from Riyadh Retail Co', 'amount' => 23000, 'matched_ref' => 'INV-2087']);
        BankTransaction::create(['bank_account_id' => $account->id, 'date' => '2026-09-26', 'description' => 'POS settlement batch 441', 'amount' => 6420]);
        BankTransaction::create(['bank_account_id' => $account->id, 'date' => '2026-09-24', 'description' => 'Gulf Supplies payment', 'amount' => -13800, 'matched_ref' => 'BILL-331']);

        JournalEntry::create(['company_id' => $alNoor->id, 'date' => '2026-09-28', 'ref' => 'INV-2087', 'account' => 'Accounts Receivable', 'debit' => 23000, 'credit' => 0]);
        JournalEntry::create(['company_id' => $alNoor->id, 'date' => '2026-09-28', 'ref' => 'INV-2087', 'account' => 'Sales Revenue', 'debit' => 0, 'credit' => 20000]);
        JournalEntry::create(['company_id' => $alNoor->id, 'date' => '2026-09-28', 'ref' => 'INV-2087', 'account' => 'Output VAT', 'debit' => 0, 'credit' => 3000]);
        JournalEntry::create(['company_id' => $alNoor->id, 'date' => '2026-09-25', 'ref' => 'BILL-331', 'account' => 'Purchases', 'debit' => 12000, 'credit' => 0]);
        JournalEntry::create(['company_id' => $alNoor->id, 'date' => '2026-09-25', 'ref' => 'BILL-331', 'account' => 'Input VAT', 'debit' => 1800, 'credit' => 0]);
        JournalEntry::create(['company_id' => $alNoor->id, 'date' => '2026-09-25', 'ref' => 'BILL-331', 'account' => 'Accounts Payable', 'debit' => 0, 'credit' => 13800]);

        VatReturn::create(['company_id' => $alNoor->id, 'period' => 'Q3 2026', 'output_vat' => 3000, 'input_vat' => 1800, 'net_due' => 1200, 'status' => 'Prepared']);

        SiteSetting::create(['key' => 'hero_title', 'value' => 'Clean books. A VAT return that is always ready.']);
        SiteSetting::create(['key' => 'announcement', 'value' => 'Built for Saudi businesses']);
        SiteSetting::create(['key' => 'support_email', 'value' => 'support@mizan.sa']);
        SiteSetting::create(['key' => 'trial_days', 'value' => '14']);
    }
}
