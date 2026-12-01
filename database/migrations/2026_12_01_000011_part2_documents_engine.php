<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Part 2 (Zoho adoption): items, document line items, payments,
     * credit notes and vendor credits, plus Zoho style document
     * lifecycles (Draft, Sent/Open, Partially Paid, Paid).
     */
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->string('type')->default('Service'); // Goods | Service
            $table->string('unit')->nullable();
            $table->decimal('selling_price', 14, 2)->default(0);
            $table->decimal('cost_price', 14, 2)->nullable();
            $table->text('description')->nullable();
            $table->text('purchase_description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->date('due_date')->nullable();
            $table->string('tax_mode')->default('exclusive'); // exclusive | inclusive
            $table->decimal('amount_paid', 14, 2)->default(0);
            $table->decimal('credit_applied', 14, 2)->default(0);
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->date('due_date')->nullable();
            $table->string('tax_mode')->default('exclusive');
            $table->string('discount_level')->default('line'); // line | transaction
            $table->decimal('discount_pct', 5, 2)->default(0);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->boolean('discount_after_tax')->default(false);
            $table->decimal('amount_paid', 14, 2)->default(0);
            $table->decimal('credit_applied', 14, 2)->default(0);
        });

        $lineColumns = function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->string('description');
            $table->decimal('quantity', 12, 2)->default(1);
            $table->decimal('rate', 14, 2)->default(0);
            $table->decimal('discount_pct', 5, 2)->default(0);
            $table->foreignId('tax_id')->nullable()->constrained('taxes')->nullOnDelete();
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('net_amount', 14, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->integer('sort')->default(0);
            $table->timestamps();
        };

        Schema::create('invoice_lines', function (Blueprint $table) use ($lineColumns) {
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $lineColumns($table);
        });

        Schema::create('bill_lines', function (Blueprint $table) use ($lineColumns) {
            $table->foreignId('bill_id')->constrained('bills')->cascadeOnDelete();
            $lineColumns($table);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // received | made
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('bill_id')->nullable()->constrained('bills')->cascadeOnDelete();
            $table->date('date');
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('mode')->default('Cash');
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        $creditColumns = function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->string('number');
            $table->date('date');
            $table->string('reason')->nullable();
            $table->decimal('net', 14, 2)->default(0);
            $table->decimal('vat_amount', 14, 2)->default(0);
            $table->decimal('gross', 14, 2)->default(0);
            $table->decimal('applied_amount', 14, 2)->default(0);
            $table->string('status')->default('Open');
            $table->text('notes')->nullable();
            $table->timestamps();
        };

        Schema::create('credit_notes', function (Blueprint $table) use ($creditColumns) {
            $creditColumns($table);
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
        });

        Schema::create('credit_note_lines', function (Blueprint $table) use ($lineColumns) {
            $table->foreignId('credit_note_id')->constrained('credit_notes')->cascadeOnDelete();
            $lineColumns($table);
        });

        Schema::create('credit_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('credit_note_id')->constrained('credit_notes')->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->decimal('amount', 14, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('vendor_credits', function (Blueprint $table) use ($creditColumns) {
            $creditColumns($table);
            $table->foreignId('bill_id')->nullable()->constrained('bills')->nullOnDelete();
        });

        Schema::create('vendor_credit_lines', function (Blueprint $table) use ($lineColumns) {
            $table->foreignId('vendor_credit_id')->constrained('vendor_credits')->cascadeOnDelete();
            $lineColumns($table);
        });

        Schema::create('vendor_credit_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_credit_id')->constrained('vendor_credits')->cascadeOnDelete();
            $table->foreignId('bill_id')->constrained('bills')->cascadeOnDelete();
            $table->decimal('amount', 14, 2)->default(0);
            $table->timestamps();
        });

        // Zoho style lifecycle names for existing documents.
        DB::table('invoices')->whereIn('status', ['Ready to post', 'Posted'])->update(['status' => 'Sent']);
        DB::table('bills')->whereIn('status', ['Ready to post', 'Posted'])->update(['status' => 'Open']);
        DB::table('invoices')->whereNull('due_date')->update(['due_date' => DB::raw('date')]);
        DB::table('bills')->whereNull('due_date')->update(['due_date' => DB::raw('date')]);
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_credit_applications');
        Schema::dropIfExists('vendor_credit_lines');
        Schema::dropIfExists('vendor_credits');
        Schema::dropIfExists('credit_applications');
        Schema::dropIfExists('credit_note_lines');
        Schema::dropIfExists('credit_notes');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('bill_lines');
        Schema::dropIfExists('invoice_lines');
        Schema::dropIfExists('items');
    }
};
