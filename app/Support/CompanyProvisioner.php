<?php

namespace App\Support;

use App\Models\BankAccount;
use App\Models\Company;
use App\Models\Tax;

/**
 * Everything a brand new company workspace starts with, the same
 * defaults the demo companies were seeded with.
 */
class CompanyProvisioner
{
    public static function provision(Company $company): void
    {
        Tax::create(['company_id' => $company->id, 'name' => 'VAT 15%', 'rate' => 15, 'category' => 'standard', 'is_default' => true]);
        Tax::create(['company_id' => $company->id, 'name' => 'Zero rated', 'rate' => 0, 'category' => 'zero']);
        Tax::create(['company_id' => $company->id, 'name' => 'Exempt', 'rate' => 0, 'category' => 'exempt']);

        ChartDefaults::seedFor($company->id);
        $petty = BankAccount::create(['company_id' => $company->id, 'bank_name' => 'Petty Cash', 'account_last4' => null, 'balance' => 0, 'type' => 'Cash', 'opening_balance' => 0]);
        ChartDefaults::chartForBank($petty);
    }
}
