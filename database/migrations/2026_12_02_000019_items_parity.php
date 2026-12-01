<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Zoho parity round 2 (items): sales and purchase sections carry
     * their own ledger accounts, the item carries a default tax and a
     * preferred vendor, services can be digital, and each section can
     * be switched off (an item can be sales only or purchase only).
     */
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->boolean('sales_info')->default(true);
            $table->boolean('purchase_info')->default(true);
            $table->unsignedBigInteger('sales_account_id')->nullable();
            $table->unsignedBigInteger('purchase_account_id')->nullable();
            $table->unsignedBigInteger('tax_id')->nullable();
            $table->unsignedBigInteger('preferred_vendor_id')->nullable();
            $table->boolean('is_digital_service')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['sales_info', 'purchase_info', 'sales_account_id', 'purchase_account_id', 'tax_id', 'preferred_vendor_id', 'is_digital_service']);
        });
    }
};
