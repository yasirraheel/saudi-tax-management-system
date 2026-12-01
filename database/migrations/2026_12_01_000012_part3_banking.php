<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Part 3 (Zoho adoption): real banking. Accounts get a type and an
     * opening balance; statement lines get a category, a source, a
     * counted flag (whether the line currently counts toward the book
     * balance), a link to the payment they match, and a reconciled
     * stamp. Imported lines start uncategorized and uncounted, exactly
     * like Zoho: they only reach the books when categorized, and a
     * matched line never double counts because its payment already
     * moved the balance.
     */
    public function up(): void
    {
        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->string('type')->default('Bank'); // Bank | Credit Card | Cash
            $table->decimal('opening_balance', 14, 2)->default(0);
        });

        Schema::table('bank_transactions', function (Blueprint $table) {
            $table->string('category')->nullable();
            $table->string('source')->default('manual'); // manual | import
            $table->boolean('counted')->default(true);
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->timestamp('reconciled_at')->nullable();
        });

        Schema::create('reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_account_id')->constrained('bank_accounts')->cascadeOnDelete();
            $table->date('statement_date');
            $table->decimal('statement_balance', 14, 2);
            $table->decimal('book_balance', 14, 2);
            $table->timestamps();
        });

        // Opening balance is whatever the current balance cannot explain
        // through the lines already on the account.
        foreach (DB::table('bank_accounts')->get() as $account) {
            $sum = (float) DB::table('bank_transactions')->where('bank_account_id', $account->id)->sum('amount');
            DB::table('bank_accounts')->where('id', $account->id)->update([
                'opening_balance' => round((float) $account->balance - $sum, 2),
                'type' => $account->bank_name === 'Petty Cash' ? 'Cash' : 'Bank',
            ]);
        }
        DB::table('bank_transactions')->where('source', 'import')->update(['counted' => false]);
    }

    public function down(): void
    {
        Schema::dropIfExists('reconciliations');
        Schema::table('bank_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_id');
            $table->dropColumn(['category', 'source', 'counted', 'reconciled_at']);
        });
        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->dropColumn(['type', 'opening_balance']);
        });
    }
};
