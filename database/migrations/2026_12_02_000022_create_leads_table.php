<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Platform Leads CRM (admin panel only): businesses scraped from
 * Google Maps and approached for Mizan accounting and ShahabTech
 * website services. Platform level on purpose, these are not tenant
 * data, so there is no company_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('business_name');
            $table->string('category')->nullable();
            $table->string('city')->nullable();
            $table->string('phone', 40);
            $table->string('website')->nullable();
            $table->string('address')->nullable();
            $table->decimal('rating', 3, 1)->nullable();
            $table->unsignedInteger('reviews_count')->nullable();
            $table->string('maps_url')->nullable();
            $table->string('source')->default('Google Maps');
            $table->string('status', 30)->default('new');
            $table->text('notes')->nullable();
            $table->date('contacted_at')->nullable();
            $table->date('follow_up_at')->nullable();
            $table->timestamps();
            $table->index('status');
            $table->index('city');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
