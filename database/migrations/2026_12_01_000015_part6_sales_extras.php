<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('contact_id')->nullable();
            $table->string('number');
            $table->date('date');
            $table->date('expiry_date')->nullable();
            $table->string('reference')->nullable();
            $table->string('tax_mode')->default('exclusive');
            $table->text('notes')->nullable();
            $table->decimal('net', 15, 2)->default(0);
            $table->decimal('vat_amount', 15, 2)->default(0);
            $table->decimal('gross', 15, 2)->default(0);
            $table->unsignedBigInteger('tax_id')->nullable();
            $table->decimal('vat_rate', 8, 2)->default(0);
            $table->string('status')->default('Draft');
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->timestamps();
        });

        Schema::create('quote_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('item_id')->nullable();
            $table->string('description')->nullable();
            $table->decimal('quantity', 15, 2)->default(1);
            $table->decimal('rate', 15, 2)->default(0);
            $table->decimal('discount_pct', 8, 2)->default(0);
            $table->unsignedBigInteger('tax_id')->nullable();
            $table->decimal('tax_rate', 8, 2)->default(0);
            $table->decimal('net_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('delivery_challans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('contact_id')->nullable();
            $table->string('number');
            $table->date('date');
            $table->string('reference')->nullable();
            $table->string('tax_mode')->default('exclusive');
            $table->text('notes')->nullable();
            $table->decimal('net', 15, 2)->default(0);
            $table->decimal('vat_amount', 15, 2)->default(0);
            $table->decimal('gross', 15, 2)->default(0);
            $table->unsignedBigInteger('tax_id')->nullable();
            $table->decimal('vat_rate', 8, 2)->default(0);
            $table->string('status')->default('Draft');
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->timestamps();
        });

        Schema::create('delivery_challan_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_challan_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('item_id')->nullable();
            $table->string('description')->nullable();
            $table->decimal('quantity', 15, 2)->default(1);
            $table->decimal('rate', 15, 2)->default(0);
            $table->decimal('discount_pct', 8, 2)->default(0);
            $table->unsignedBigInteger('tax_id')->nullable();
            $table->decimal('tax_rate', 8, 2)->default(0);
            $table->decimal('net_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('recurring_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('type'); // invoice, bill, expense
            $table->string('name');
            $table->unsignedBigInteger('contact_id')->nullable();
            $table->string('paid_to')->nullable(); // expenses
            $table->string('category')->nullable(); // expenses
            $table->decimal('gross_amount', 15, 2)->nullable(); // expenses
            $table->unsignedBigInteger('tax_id')->nullable();
            $table->string('tax_mode')->default('exclusive');
            $table->string('discount_level')->nullable(); // bills
            $table->decimal('discount_pct', 8, 2)->default(0); // bills
            $table->boolean('discount_after_tax')->default(false); // bills
            $table->text('lines')->nullable(); // JSON line rows for invoices and bills
            $table->text('notes')->nullable();
            $table->string('frequency_unit')->default('month'); // day, week, month, year
            $table->unsignedInteger('frequency_every')->default(1);
            $table->date('starts_on');
            $table->date('next_run_on');
            $table->date('ends_on')->nullable();
            $table->unsignedInteger('occurrences_limit')->nullable();
            $table->unsignedInteger('occurrences_done')->default(0);
            $table->date('last_run_on')->nullable();
            $table->string('last_document_number')->nullable();
            $table->string('status')->default('Active'); // Active, Paused, Stopped
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_profiles');
        Schema::dropIfExists('delivery_challan_lines');
        Schema::dropIfExists('delivery_challans');
        Schema::dropIfExists('quote_lines');
        Schema::dropIfExists('quotes');
    }
};
