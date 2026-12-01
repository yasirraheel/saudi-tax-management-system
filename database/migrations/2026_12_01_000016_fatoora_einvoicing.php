<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('cr_number')->nullable();
            $table->string('street')->nullable();
            $table->string('building_number')->nullable();
            $table->string('district')->nullable();
            $table->string('postal_code')->nullable();
            $table->string('fatoora_env')->default('sandbox');
            $table->string('fatoora_egs_name')->nullable();
            $table->string('fatoora_egs_serial')->nullable();
            $table->string('fatoora_short_address')->nullable();
            $table->string('fatoora_business_category')->nullable();
            $table->text('fatoora_private_key')->nullable();
            $table->text('fatoora_csr')->nullable();
            $table->text('fatoora_compliance_token')->nullable();
            $table->string('fatoora_compliance_secret')->nullable();
            $table->string('fatoora_compliance_request_id')->nullable();
            $table->text('fatoora_production_token')->nullable();
            $table->string('fatoora_production_secret')->nullable();
            $table->unsignedBigInteger('fatoora_icv')->default(0);
            $table->text('fatoora_last_hash')->nullable();
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->string('city')->nullable();
            $table->string('street')->nullable();
            $table->string('building_number')->nullable();
            $table->string('district')->nullable();
            $table->string('postal_code')->nullable();
        });

        $fatoora = function (Blueprint $table) {
            $table->string('fatoora_uuid')->nullable();
            $table->unsignedBigInteger('fatoora_icv')->nullable();
            $table->text('fatoora_pih')->nullable();
            $table->string('fatoora_hash')->nullable();
            $table->text('fatoora_qr')->nullable();
            $table->longText('fatoora_xml')->nullable();
            $table->string('fatoora_status')->nullable();
            $table->text('fatoora_response')->nullable();
            $table->string('transaction_type')->default('standard');
        };

        Schema::table('invoices', function (Blueprint $table) use ($fatoora) {
            $fatoora($table);
            $table->string('invoice_kind')->default('auto');
        });

        Schema::table('credit_notes', function (Blueprint $table) use ($fatoora) {
            $fatoora($table);
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['cr_number', 'street', 'building_number', 'district', 'postal_code',
                'fatoora_env', 'fatoora_egs_name', 'fatoora_egs_serial', 'fatoora_short_address', 'fatoora_business_category',
                'fatoora_private_key', 'fatoora_csr', 'fatoora_compliance_token', 'fatoora_compliance_secret',
                'fatoora_compliance_request_id', 'fatoora_production_token', 'fatoora_production_secret',
                'fatoora_icv', 'fatoora_last_hash']);
        });
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn(['city', 'street', 'building_number', 'district', 'postal_code']);
        });
        $cols = ['fatoora_uuid', 'fatoora_icv', 'fatoora_pih', 'fatoora_hash', 'fatoora_qr', 'fatoora_xml', 'fatoora_status', 'fatoora_response', 'transaction_type'];
        Schema::table('invoices', function (Blueprint $table) use ($cols) {
            $table->dropColumn(array_merge($cols, ['invoice_kind']));
        });
        Schema::table('credit_notes', function (Blueprint $table) use ($cols) {
            $table->dropColumn($cols);
        });
    }
};
