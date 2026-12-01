<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Parity round 5: the missing modules.
 * Time Tracking (projects, tasks, project users, timesheets),
 * Budgets, Documents, Tax Payments, Currency Adjustments and
 * Transaction Locking. Expenses gain a project link so the
 * Expenses by Project report has real data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code')->nullable();
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->string('billing_method')->default('Fixed Cost for Project');
            $table->decimal('billing_amount', 14, 2)->default(0);
            $table->text('description')->nullable();
            $table->decimal('cost_budget', 14, 2)->nullable();
            $table->decimal('revenue_budget', 14, 2)->nullable();
            $table->decimal('hours_budget', 10, 2)->nullable();
            $table->boolean('is_watchlist')->default(false);
            $table->string('status')->default('Active');
            $table->timestamps();
        });

        Schema::create('project_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('billable')->default(true);
            $table->decimal('rate', 12, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('project_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('hourly_rate', 12, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('timesheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('project_tasks')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->unsignedInteger('minutes')->default(0);
            $table->boolean('billable')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('fiscal_year');
            $table->string('period')->default('Monthly');
            $table->json('amounts')->nullable();
            $table->timestamps();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('folder')->default('Files');
            $table->string('original_name');
            $table->string('path');
            $table->unsignedBigInteger('size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('attachable_type')->nullable();
            $table->unsignedBigInteger('attachable_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tax_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vat_return_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->decimal('amount', 14, 2);
            $table->foreignId('bank_account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('currency_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('currency', 10);
            $table->decimal('exchange_rate', 14, 6)->default(1);
            $table->decimal('amount', 14, 2);
            $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('module_locks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('module');
            $table->date('locked_through');
            $table->string('reason')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'module']);
        });

        if (! Schema::hasColumn('expenses', 'project_id')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('expenses', 'project_id')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropConstrainedForeignId('project_id');
            });
        }
        Schema::dropIfExists('module_locks');
        Schema::dropIfExists('currency_adjustments');
        Schema::dropIfExists('tax_payments');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('timesheets');
        Schema::dropIfExists('project_users');
        Schema::dropIfExists('project_tasks');
        Schema::dropIfExists('projects');
    }
};
