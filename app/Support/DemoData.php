<?php

namespace App\Support;

/**
 * Static demo data for the template build.
 * Replace these arrays with Eloquent queries when the real backend lands.
 * The seeded database contains the same records (see database/seeders).
 */
class DemoData
{
    public static function invoices(): array
    {
        return [
            ['number' => 'INV-2087', 'contact' => 'Riyadh Retail Co', 'date' => '2026-09-28', 'net' => 20000, 'vat' => 3000, 'gross' => 23000, 'status' => 'Draft'],
            ['number' => 'INV-2086', 'contact' => 'Jeddah Foods Group', 'date' => '2026-09-21', 'net' => 8400, 'vat' => 1260, 'gross' => 9660, 'status' => 'Ready to post'],
            ['number' => 'INV-2085', 'contact' => 'Dammam Logistics', 'date' => '2026-09-14', 'net' => 15250, 'vat' => 2287, 'gross' => 17537, 'status' => 'Posted'],
            ['number' => 'INV-2084', 'contact' => 'Riyadh Retail Co', 'date' => '2026-09-05', 'net' => 5900, 'vat' => 885, 'gross' => 6785, 'status' => 'Posted'],
        ];
    }

    public static function bills(): array
    {
        return [
            ['number' => 'BILL-331', 'contact' => 'Gulf Supplies', 'date' => '2026-09-25', 'net' => 12000, 'vat' => 1800, 'gross' => 13800, 'status' => 'Ready to post'],
            ['number' => 'BILL-330', 'contact' => 'Saudi Telecom', 'date' => '2026-09-18', 'net' => 2400, 'vat' => 360, 'gross' => 2760, 'status' => 'Posted'],
            ['number' => 'BILL-329', 'contact' => 'Aramco Services', 'date' => '2026-09-09', 'net' => 7300, 'vat' => 1095, 'gross' => 8395, 'status' => 'Posted'],
        ];
    }

    public static function expenses(): array
    {
        return [
            ['number' => 'EXP-1042', 'contact' => 'Saudi Telecom', 'date' => '2026-09-27', 'category' => 'Utilities', 'net' => 1000, 'vat' => 150, 'gross' => 1150, 'status' => 'VAT check'],
            ['number' => 'EXP-1041', 'contact' => 'Office Depot KSA', 'date' => '2026-09-20', 'category' => 'Office supplies', 'net' => 640, 'vat' => 96, 'gross' => 736, 'status' => 'Posted'],
            ['number' => 'EXP-1040', 'contact' => 'Fuel Station 12', 'date' => '2026-09-12', 'category' => 'Transport', 'net' => 380, 'vat' => 57, 'gross' => 437, 'status' => 'Posted'],
        ];
    }

    public static function contacts(): array
    {
        return [
            ['name' => 'Riyadh Retail Co', 'type' => 'Customer', 'vat' => '300122345600003', 'email' => 'accounts@riyadhretail.sa', 'balance' => 23000],
            ['name' => 'Gulf Supplies', 'type' => 'Supplier', 'vat' => '300198765400003', 'email' => 'sales@gulfsupplies.sa', 'balance' => -13800],
            ['name' => 'Jeddah Foods Group', 'type' => 'Customer', 'vat' => '300155443300003', 'email' => 'finance@jeddahfoods.sa', 'balance' => 9660],
            ['name' => 'Saudi Telecom', 'type' => 'Supplier', 'vat' => '300100200300003', 'email' => 'billing@stc.sa', 'balance' => -2760],
        ];
    }

    public static function bankLines(): array
    {
        return [
            ['date' => '2026-09-29', 'description' => 'Transfer from Riyadh Retail Co', 'amount' => 23000, 'matched' => 'INV-2087'],
            ['date' => '2026-09-26', 'description' => 'POS settlement batch 441', 'amount' => 6420, 'matched' => null],
            ['date' => '2026-09-24', 'description' => 'Gulf Supplies payment', 'amount' => -13800, 'matched' => 'BILL-331'],
            ['date' => '2026-09-22', 'description' => 'Bank fees', 'amount' => -95, 'matched' => null],
        ];
    }

    public static function journal(): array
    {
        return [
            ['date' => '2026-09-28', 'ref' => 'INV-2087', 'account' => 'Accounts Receivable', 'debit' => 23000, 'credit' => 0],
            ['date' => '2026-09-28', 'ref' => 'INV-2087', 'account' => 'Sales Revenue', 'debit' => 0, 'credit' => 20000],
            ['date' => '2026-09-28', 'ref' => 'INV-2087', 'account' => 'Output VAT', 'debit' => 0, 'credit' => 3000],
            ['date' => '2026-09-25', 'ref' => 'BILL-331', 'account' => 'Purchases', 'debit' => 12000, 'credit' => 0],
            ['date' => '2026-09-25', 'ref' => 'BILL-331', 'account' => 'Input VAT', 'debit' => 1800, 'credit' => 0],
            ['date' => '2026-09-25', 'ref' => 'BILL-331', 'account' => 'Accounts Payable', 'debit' => 0, 'credit' => 13800],
        ];
    }

    public static function plans(): array
    {
        return [
            ['name' => 'Starter', 'price' => 39, 'companies' => '1 company, 2 users', 'features' => ['Invoices, bills, expenses', 'VAT return preparation', 'Core reports']],
            ['name' => 'Professional', 'price' => 69, 'companies' => '3 companies, 5 users', 'features' => ['Everything in Starter', 'Bank reconciliation', 'CSV import, recurring entries', 'Invoice scanning quota']],
            ['name' => 'Accountant', 'price' => 149, 'companies' => 'Unlimited client companies', 'features' => ['Everything in Professional', 'Client review queues', 'Team roles, audit trail']],
        ];
    }

    public static function tenants(): array
    {
        return [
            ['company' => 'Al Noor Trading LLC', 'owner' => 'Ahmed Al Noor', 'plan' => 'Professional', 'users' => 4, 'status' => 'Active', 'joined' => '2026-03-14'],
            ['company' => 'Jeddah Foods Group', 'owner' => 'Sara Khan', 'plan' => 'Starter', 'users' => 2, 'status' => 'Active', 'joined' => '2026-05-02'],
            ['company' => 'Dammam Logistics', 'owner' => 'Omar Farouk', 'plan' => 'Accountant', 'users' => 9, 'status' => 'Trial', 'joined' => '2026-09-19'],
            ['company' => 'Riyadh Retail Co', 'owner' => 'Layla Haddad', 'plan' => 'Professional', 'users' => 5, 'status' => 'Suspended', 'joined' => '2025-12-08'],
        ];
    }

    public static function users(): array
    {
        return [
            ['name' => 'Ahmed Al Noor', 'email' => 'ahmed@alnoor.sa', 'company' => 'Al Noor Trading LLC', 'role' => 'Owner', 'status' => 'Active'],
            ['name' => 'Fatima Zahra', 'email' => 'fatima@alnoor.sa', 'company' => 'Al Noor Trading LLC', 'role' => 'Accountant', 'status' => 'Active'],
            ['name' => 'Sara Khan', 'email' => 'sara@jeddahfoods.sa', 'company' => 'Jeddah Foods Group', 'role' => 'Owner', 'status' => 'Active'],
            ['name' => 'Omar Farouk', 'email' => 'omar@dammamlog.sa', 'company' => 'Dammam Logistics', 'role' => 'Owner', 'status' => 'Invited'],
        ];
    }
}
