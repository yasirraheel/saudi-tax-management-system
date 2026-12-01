<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Part 5 (Zoho adoption): VAT returns become real period records.
     * The period range, the computed 16 ZATCA boxes with their manual
     * adjustments (kept in details), and the previous period
     * corrections figure (box 15) all live on the return itself.
     */
    public function up(): void
    {
        Schema::table('vat_returns', function (Blueprint $table) {
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->json('details')->nullable();
            $table->decimal('corrections', 14, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('vat_returns', function (Blueprint $table) {
            $table->dropColumn(['period_start', 'period_end', 'details', 'corrections']);
        });
    }
};
