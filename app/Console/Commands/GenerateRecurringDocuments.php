<?php

namespace App\Console\Commands;

use App\Support\RecurringGenerator;
use Illuminate\Console\Command;

class GenerateRecurringDocuments extends Command
{
    protected $signature = 'recurring:generate';
    protected $description = 'Create the documents that are due from active recurring profiles';

    public function handle(): int
    {
        $count = RecurringGenerator::generateAllDue();
        $this->info("Generated {$count} recurring document(s).");
        return self::SUCCESS;
    }
}
