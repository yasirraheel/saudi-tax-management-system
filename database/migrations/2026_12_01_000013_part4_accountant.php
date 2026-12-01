<?php

use App\Support\ChartDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Part 4 (Zoho adoption): the accountant layer. A real chart of
     * accounts per company, and a proper double entry journal: entries
     * with lines, each line pointing at a chart account. The old flat
     * demo journal table (one row per line, account as free text) is
     * replaced; its rows were demo scaffolding only. Existing
     * companies receive the Saudi default chart here, and their bank
     * accounts are linked to the chart account they post to.
     */
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type'); // Asset | Liability | Equity | Income | Expense
            $table->string('detail')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
            $table->unique(['company_id', 'name']);
        });

        Schema::dropIfExists('journal_entries');
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('number');
            $table->date('date');
            $table->string('source')->default('manual'); // manual | invoice | bill | expense | payment | credit_note | vendor_credit
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->decimal('debit', 14, 2)->default(0);
            $table->decimal('credit', 14, 2)->default(0);
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->foreignId('chart_account_id')->nullable()->constrained('accounts')->nullOnDelete();
        });

        foreach (DB::table('companies')->pluck('id') as $companyId) {
            ChartDefaults::seedFor((int) $companyId);
        }
        foreach (DB::table('bank_accounts')->get() as $bank) {
            $account = DB::table('accounts')->where('company_id', $bank->company_id)->where('name', $bank->bank_name)->first();
            if (! $account) {
                $id = DB::table('accounts')->insertGetId([
                    'company_id' => $bank->company_id, 'name' => $bank->bank_name,
                    'type' => ($bank->type ?? 'Bank') === 'Credit Card' ? 'Liability' : 'Asset',
                    'detail' => $bank->type ?? 'Bank', 'is_system' => false,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            } else {
                $id = $account->id;
            }
            DB::table('bank_accounts')->where('id', $bank->id)->update(['chart_account_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('chart_account_id');
        });
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('accounts');
    }
};
