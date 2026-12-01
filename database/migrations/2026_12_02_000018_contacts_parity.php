<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Zoho parity round 2 (contacts): the full contact record.
     * Primary contact person, display name, tax treatment, place or
     * source of supply, buyer ID, currency, ledger account, opening
     * balance, payment terms, portal flag, language, remarks, tags,
     * custom fields, status, a full billing address and a separate
     * shipping address, plus contact persons and additional addresses.
     */
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->string('entity_type')->default('Business'); // Business | Individual
            $table->string('salutation')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('display_name')->nullable();
            $table->string('mobile')->nullable();
            $table->string('skype')->nullable();
            $table->string('designation')->nullable();
            $table->string('department')->nullable();
            $table->string('website')->nullable();
            $table->string('social_x')->nullable();
            $table->string('social_facebook')->nullable();
            $table->string('tax_treatment')->nullable(); // VAT Registered | Non VAT Registered
            $table->string('supply_place')->nullable(); // Place of Supply (customer) / Source of Supply (vendor)
            $table->string('buyer_id_type')->nullable();
            $table->string('buyer_id_value')->nullable();
            $table->string('currency', 8)->default('SAR');
            $table->unsignedBigInteger('ledger_account_id')->nullable();
            $table->decimal('opening_balance', 14, 2)->default(0);
            $table->string('payment_terms')->default('Due on Receipt');
            $table->boolean('portal_enabled')->default(false);
            $table->string('language')->default('English');
            $table->text('remarks')->nullable();
            $table->string('tags')->nullable();
            $table->text('custom_fields')->nullable(); // JSON object of label => value
            $table->string('status')->default('Active'); // Active | Inactive
            // Billing address completion (city, street, building_number,
            // district and postal_code already exist from Fatoora).
            $table->string('attention')->nullable();
            $table->string('country')->default('Saudi Arabia');
            $table->string('additional_number')->nullable();
            $table->string('state')->nullable();
            $table->string('address_phone')->nullable();
            $table->string('fax')->nullable();
            // Shipping address (separate set).
            $table->string('shipping_attention')->nullable();
            $table->string('shipping_country')->nullable();
            $table->string('shipping_building_number')->nullable();
            $table->string('shipping_street')->nullable();
            $table->string('shipping_additional_number')->nullable();
            $table->string('shipping_district')->nullable();
            $table->string('shipping_city')->nullable();
            $table->string('shipping_state')->nullable();
            $table->string('shipping_postal_code')->nullable();
            $table->string('shipping_phone')->nullable();
            $table->string('shipping_fax')->nullable();
        });

        DB::table('contacts')->update([
            'display_name' => DB::raw('name'),
            'tax_treatment' => DB::raw("CASE WHEN vat_number IS NOT NULL AND vat_number <> '' THEN 'VAT Registered' ELSE 'Non VAT Registered' END"),
        ]);

        Schema::create('contact_persons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $table->string('salutation')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('work_phone')->nullable();
            $table->string('mobile')->nullable();
            $table->timestamps();
        });

        Schema::create('contact_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $table->string('label')->nullable();
            $table->string('attention')->nullable();
            $table->string('country')->nullable();
            $table->string('building_number')->nullable();
            $table->string('street')->nullable();
            $table->string('additional_number')->nullable();
            $table->string('district')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('zip')->nullable();
            $table->string('phone')->nullable();
            $table->string('fax')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_addresses');
        Schema::dropIfExists('contact_persons');
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn(['entity_type', 'salutation', 'first_name', 'last_name', 'display_name', 'mobile', 'skype', 'designation', 'department', 'website', 'social_x', 'social_facebook', 'tax_treatment', 'supply_place', 'buyer_id_type', 'buyer_id_value', 'currency', 'ledger_account_id', 'opening_balance', 'payment_terms', 'portal_enabled', 'language', 'remarks', 'tags', 'custom_fields', 'status', 'attention', 'country', 'additional_number', 'state', 'address_phone', 'fax', 'shipping_attention', 'shipping_country', 'shipping_building_number', 'shipping_street', 'shipping_additional_number', 'shipping_district', 'shipping_city', 'shipping_state', 'shipping_postal_code', 'shipping_phone', 'shipping_fax']);
        });
    }
};
