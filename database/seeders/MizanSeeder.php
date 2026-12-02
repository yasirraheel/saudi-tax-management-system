<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Bill;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Item;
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

        $alNoor = Company::create(['name' => 'Al Noor Trading LLC', 'vat_number' => '300112223300003', 'city' => 'Riyadh', 'plan_id' => $pro->id, 'status' => 'Active',
            'cr_number' => '1010123456', 'street' => 'King Fahd Road', 'building_number' => '1234', 'district' => 'Al Olaya', 'postal_code' => '12212',
            'fatoora_egs_name' => 'Al Noor EGS 1', 'fatoora_short_address' => 'RRRD1234', 'fatoora_business_category' => 'Information Technology']);
        $jeddah = Company::create(['name' => 'Jeddah Foods Group', 'vat_number' => '300155443300003', 'city' => 'Jeddah', 'plan_id' => $starter->id, 'status' => 'Active']);

        Admin::create(['name' => 'Platform Admin', 'email' => 'admin@mizan.sa', 'password' => Hash::make('password')]);
        User::create(['name' => 'Ahmed Al Noor', 'email' => 'ahmed@alnoor.sa', 'password' => Hash::make('password'), 'company_id' => $alNoor->id, 'role' => 'Owner', 'email_verified_at' => now()]);
        User::create(['name' => 'Mizan User', 'email' => 'user@mizan.sa', 'password' => Hash::make('password'), 'company_id' => $alNoor->id, 'role' => 'Owner', 'email_verified_at' => now()]);
        User::create(['name' => 'Fatima Zahra', 'email' => 'fatima@alnoor.sa', 'password' => Hash::make('password'), 'company_id' => $alNoor->id, 'role' => 'Accountant', 'email_verified_at' => now()]);
        User::create(['name' => 'Sara Khan', 'email' => 'sara@jeddahfoods.sa', 'password' => Hash::make('password'), 'company_id' => $jeddah->id, 'role' => 'Owner', 'email_verified_at' => now()]);

        $riyadh = Contact::create(['company_id' => $alNoor->id, 'name' => 'Riyadh Retail Co', 'type' => 'Customer', 'vat_number' => '300122345600003', 'email' => 'accounts@riyadhretail.sa',
            'city' => 'Riyadh', 'street' => 'Tahlia Street', 'building_number' => '55', 'district' => 'Al Malaz', 'postal_code' => '11411']);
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

        $inv2087 = Invoice::create(['company_id' => $alNoor->id, 'contact_id' => $riyadh->id, 'number' => 'INV-2087', 'date' => '2026-09-28', 'due_date' => '2026-10-12', 'net' => 20000, 'vat_rate' => 15, 'tax_id' => $alNoorVat->id, 'vat_amount' => 3000, 'gross' => 23000, 'status' => 'Draft']);
        $inv2086 = Invoice::create(['company_id' => $alNoor->id, 'contact_id' => $riyadh->id, 'number' => 'INV-2086', 'date' => '2026-09-21', 'due_date' => '2026-10-05', 'net' => 8400, 'vat_rate' => 15, 'tax_id' => $alNoorVat->id, 'vat_amount' => 1260, 'gross' => 9660, 'status' => 'Sent']);
        $bill331 = Bill::create(['company_id' => $alNoor->id, 'contact_id' => $gulf->id, 'number' => 'BILL-331', 'date' => '2026-09-25', 'due_date' => '2026-10-09', 'net' => 12000, 'vat_rate' => 15, 'tax_id' => $alNoorVat->id, 'vat_amount' => 1800, 'gross' => 13800, 'status' => 'Open']);
        $bill330 = Bill::create(['company_id' => $alNoor->id, 'contact_id' => $stc->id, 'number' => 'BILL-330', 'date' => '2026-09-18', 'due_date' => '2026-10-02', 'net' => 2400, 'vat_rate' => 15, 'tax_id' => $alNoorVat->id, 'vat_amount' => 360, 'gross' => 2760, 'status' => 'Open']);

        // Part 2: catalogue items and the line items behind the demo documents.
        $wifi = Item::create(['company_id' => $alNoor->id, 'name' => 'Managed Wi-Fi rollout', 'type' => 'Service', 'unit' => 'site', 'selling_price' => 1200, 'cost_price' => 700, 'description' => 'Full site Wi-Fi design, install and handover', 'purchase_description' => 'Subcontracted Wi-Fi install work']);
        $cabling = Item::create(['company_id' => $alNoor->id, 'name' => 'Structured cabling', 'type' => 'Service', 'unit' => 'point', 'selling_price' => 500, 'cost_price' => 260, 'description' => 'Cat6 data point, terminated and tested', 'purchase_description' => 'Cabling labour per point']);
        $cableRoll = Item::create(['company_id' => $alNoor->id, 'name' => 'Cat6 cable roll 305m', 'type' => 'Goods', 'unit' => 'roll', 'selling_price' => 620, 'cost_price' => 300, 'description' => '305 metre Cat6 UTP roll', 'purchase_description' => '305 metre Cat6 UTP roll']);
        Item::create(['company_id' => $alNoor->id, 'name' => 'Business internet line', 'type' => 'Service', 'unit' => 'month', 'selling_price' => 2400, 'cost_price' => 2400, 'description' => 'Monthly business fibre line', 'purchase_description' => 'Monthly business fibre line']);

        $inv2087->lines()->createMany([
            ['item_id' => $wifi->id, 'description' => 'Full site Wi-Fi design, install and handover', 'quantity' => 10, 'rate' => 1200, 'tax_id' => $alNoorVat->id, 'tax_rate' => 15, 'net_amount' => 12000, 'tax_amount' => 1800, 'total_amount' => 13800, 'sort' => 0],
            ['item_id' => $cabling->id, 'description' => 'Cat6 data point, terminated and tested', 'quantity' => 16, 'rate' => 500, 'tax_id' => $alNoorVat->id, 'tax_rate' => 15, 'net_amount' => 8000, 'tax_amount' => 1200, 'total_amount' => 9200, 'sort' => 1],
        ]);
        $inv2086->lines()->createMany([
            ['item_id' => $wifi->id, 'description' => 'Full site Wi-Fi design, install and handover', 'quantity' => 7, 'rate' => 1200, 'tax_id' => $alNoorVat->id, 'tax_rate' => 15, 'net_amount' => 8400, 'tax_amount' => 1260, 'total_amount' => 9660, 'sort' => 0],
        ]);
        $bill331->lines()->createMany([
            ['item_id' => $cableRoll->id, 'description' => '305 metre Cat6 UTP roll', 'quantity' => 40, 'rate' => 300, 'tax_id' => $alNoorVat->id, 'tax_rate' => 15, 'net_amount' => 12000, 'tax_amount' => 1800, 'total_amount' => 13800, 'sort' => 0],
        ]);
        $bill330->lines()->createMany([
            ['description' => 'Monthly business fibre line', 'quantity' => 1, 'rate' => 2400, 'tax_id' => $alNoorVat->id, 'tax_rate' => 15, 'net_amount' => 2400, 'tax_amount' => 360, 'total_amount' => 2760, 'sort' => 0],
        ]);
        $exp1042 = Expense::create(['company_id' => $alNoor->id, 'number' => 'EXP-1042', 'paid_to' => 'Saudi Telecom', 'date' => '2026-09-27', 'category' => 'Utilities', 'tax_id' => $alNoorVat->id, 'net' => 1000, 'vat_amount' => 150, 'gross' => 1150, 'status' => 'VAT check']);
        $exp1041 = Expense::create(['company_id' => $alNoor->id, 'number' => 'EXP-1041', 'paid_to' => 'Office Depot KSA', 'date' => '2026-09-20', 'category' => 'Office supplies', 'tax_id' => $alNoorVat->id, 'net' => 640, 'vat_amount' => 96, 'gross' => 736, 'status' => 'Posted']);

        // Part 6: one quote, one delivery challan and one recurring profile for Al Noor.
        $quote1 = \App\Models\Quote::create(['company_id' => $alNoor->id, 'contact_id' => $riyadh->id, 'number' => 'QT-000001', 'date' => '2026-09-25', 'expiry_date' => '2026-10-25', 'reference' => 'RFQ-118', 'tax_mode' => 'exclusive', 'net' => 5000, 'vat_amount' => 750, 'gross' => 5750, 'tax_id' => $alNoorVat->id, 'vat_rate' => 15, 'status' => 'Sent', 'notes' => 'Valid for 30 days. Installation within two weeks of acceptance.']);
        $quote1->lines()->createMany([
            ['item_id' => $cabling->id, 'description' => 'Cat6 data point, terminated and tested', 'quantity' => 10, 'rate' => 500, 'tax_id' => $alNoorVat->id, 'tax_rate' => 15, 'net_amount' => 5000, 'tax_amount' => 750, 'total_amount' => 5750, 'sort' => 0],
        ]);
        $challan1 = \App\Models\DeliveryChallan::create(['company_id' => $alNoor->id, 'contact_id' => $riyadh->id, 'number' => 'DC-000001', 'date' => '2026-09-29', 'reference' => 'INV-2086', 'tax_mode' => 'exclusive', 'net' => 8400, 'vat_amount' => 1260, 'gross' => 9660, 'tax_id' => $alNoorVat->id, 'vat_rate' => 15, 'status' => 'Delivered']);
        $challan1->lines()->createMany([
            ['item_id' => $wifi->id, 'description' => 'Full site Wi-Fi design, install and handover', 'quantity' => 7, 'rate' => 1200, 'tax_id' => $alNoorVat->id, 'tax_rate' => 15, 'net_amount' => 8400, 'tax_amount' => 1260, 'total_amount' => 9660, 'sort' => 0],
        ]);
        \App\Models\RecurringProfile::create(['company_id' => $alNoor->id, 'type' => 'invoice', 'name' => 'Monthly Wi-Fi support retainer', 'contact_id' => $riyadh->id, 'tax_mode' => 'exclusive', 'lines' => json_encode([['item_id' => $wifi->id, 'description' => 'Monthly Wi-Fi support and monitoring retainer', 'quantity' => 1, 'rate' => 1500, 'discount_pct' => 0, 'tax_id' => $alNoorVat->id]]), 'frequency_unit' => 'month', 'frequency_every' => 1, 'starts_on' => '2026-12-05', 'next_run_on' => '2026-12-05', 'status' => 'Active']);

        $account = BankAccount::create(['company_id' => $alNoor->id, 'bank_name' => 'Al Rajhi Bank', 'account_last4' => '4417', 'balance' => 184250, 'type' => 'Bank', 'opening_balance' => 168630]);
        BankTransaction::create(['bank_account_id' => $account->id, 'date' => '2026-09-29', 'description' => 'Transfer from Riyadh Retail Co', 'amount' => 23000, 'matched_ref' => 'INV-2087']);
        BankTransaction::create(['bank_account_id' => $account->id, 'date' => '2026-09-26', 'description' => 'POS settlement batch 441', 'amount' => 6420]);
        BankTransaction::create(['bank_account_id' => $account->id, 'date' => '2026-09-24', 'description' => 'Gulf Supplies payment', 'amount' => -13800, 'matched_ref' => 'BILL-331']);

        // Part 4: the Saudi chart for both companies, the bank account's
        // chart link, and the real ledger postings behind the demo
        // documents (INV-2087 stays a draft, so it posts nothing yet).
        \App\Support\ChartDefaults::seedFor($alNoor->id);
        \App\Support\ChartDefaults::seedFor($jeddah->id);
        \App\Support\ChartDefaults::chartForBank($account);
        \App\Support\Poster::invoice($inv2086);
        \App\Support\Poster::bill($bill331);
        \App\Support\Poster::bill($bill330);
        \App\Support\Poster::expense($exp1042);
        \App\Support\Poster::expense($exp1041);

        VatReturn::create(['company_id' => $alNoor->id, 'period' => 'Q3 2026', 'output_vat' => 3000, 'input_vat' => 1800, 'net_due' => 1200, 'status' => 'Prepared']);

        SiteSetting::create(['key' => 'hero_title', 'value' => 'Clean books. A VAT return that is always ready.']);
        SiteSetting::create(['key' => 'announcement', 'value' => 'Built for Saudi businesses']);
        SiteSetting::create(['key' => 'support_email', 'value' => 'support@mizan.sa']);
        SiteSetting::create(['key' => 'trial_days', 'value' => '14']);
    }
}
