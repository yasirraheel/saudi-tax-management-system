<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('rate', 5, 2)->default(0);
            $table->string('category')->default('standard'); // standard | zero | exempt
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        foreach (['invoices', 'bills', 'expenses'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->foreignId('tax_id')->nullable()->constrained('taxes')->nullOnDelete();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('status')->default('Active');
        });

        // Default Saudi taxes for every existing company, and backfill tax_id by rate.
        foreach (DB::table('companies')->pluck('id') as $cid) {
            $standard = DB::table('taxes')->insertGetId([
                'company_id' => $cid, 'name' => 'VAT 15%', 'rate' => 15, 'category' => 'standard',
                'is_default' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $zero = DB::table('taxes')->insertGetId([
                'company_id' => $cid, 'name' => 'Zero rated', 'rate' => 0, 'category' => 'zero',
                'is_default' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('taxes')->insert([
                'company_id' => $cid, 'name' => 'Exempt', 'rate' => 0, 'category' => 'exempt',
                'is_default' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach (['invoices', 'bills', 'expenses'] as $t) {
                DB::table($t)->where('company_id', $cid)->where('vat_rate', '>', 0)->update(['tax_id' => $standard]);
                DB::table($t)->where('company_id', $cid)->where('vat_rate', 0)->whereNull('tax_id')->update(['tax_id' => $zero]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('status'));
        foreach (['invoices', 'bills', 'expenses'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropConstrainedForeignId('tax_id'));
        }
        Schema::dropIfExists('taxes');
    }
};
