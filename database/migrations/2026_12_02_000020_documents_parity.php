<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Zoho parity round 3: document header fields (order number,
     * terms, supply date, salesperson, subject, terms and conditions,
     * permit number, challan type), the payments allocation model
     * (one payment across many documents, bank charges, unused
     * amounts), expense accounts with itemized lines, and a shared
     * attachments store for documents.
     */
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('order_number')->nullable();
            $table->string('terms')->nullable();
            $table->date('supply_date')->nullable();
            $table->string('salesperson')->nullable();
            $table->string('subject')->nullable();
            $table->text('terms_conditions')->nullable();
        });
        Schema::table('bills', function (Blueprint $table) {
            $table->string('order_number')->nullable();
            $table->string('permit_number')->nullable();
            $table->string('subject')->nullable();
            $table->text('terms_conditions')->nullable();
        });
        Schema::table('quotes', function (Blueprint $table) {
            $table->string('salesperson')->nullable();
            $table->string('subject')->nullable();
            $table->text('terms_conditions')->nullable();
        });
        Schema::table('delivery_challans', function (Blueprint $table) {
            $table->string('challan_type')->nullable();
            $table->text('terms_conditions')->nullable();
        });
        Schema::table('credit_notes', function (Blueprint $table) {
            $table->string('subject')->nullable();
            $table->text('terms_conditions')->nullable();
        });
        if (! Schema::hasColumn('vendor_credits', 'subject')) {
            Schema::table('vendor_credits', function (Blueprint $table) {
                $table->string('subject')->nullable();
            });
        }
        if (! Schema::hasColumn('vendor_credits', 'terms_conditions')) {
            Schema::table('vendor_credits', function (Blueprint $table) {
                $table->text('terms_conditions')->nullable();
            });
        }

        Schema::table('expenses', function (Blueprint $table) {
            $table->unsignedBigInteger('account_id')->nullable();
            $table->unsignedBigInteger('vendor_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('bank_account_id')->nullable();
            $table->string('tax_treatment')->nullable();
            $table->string('place_of_supply')->nullable();
            $table->string('reference')->nullable();
        });
        Schema::create('expense_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('expense_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('account_id')->nullable();
            $table->string('notes')->nullable();
            $table->unsignedBigInteger('tax_id')->nullable();
            $table->decimal('net_amount', 14, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->timestamps();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('number')->nullable();
            $table->decimal('bank_charges', 14, 2)->default(0);
        });
        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('bill_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 14, 2)->default(0);
            $table->timestamps();
        });
        // Existing payments were single-document: one allocation each.
        $existing = DB::table('payments')->whereNotNull('invoice_id')->orWhereNotNull('bill_id')->get();
        foreach ($existing as $p) {
            DB::table('payment_allocations')->insert([
                'company_id' => $p->company_id, 'payment_id' => $p->id,
                'invoice_id' => $p->invoice_id, 'bill_id' => $p->bill_id,
                'amount' => $p->amount, 'created_at' => $p->created_at, 'updated_at' => $p->updated_at,
            ]);
        }
        // Sequential payment numbers per company and type, oldest first.
        foreach (DB::table('payments')->select('company_id', 'type')->distinct()->get() as $group) {
            $n = 0;
            $rows = DB::table('payments')->where('company_id', $group->company_id)->where('type', $group->type)->orderBy('id')->get();
            foreach ($rows as $row) {
                $n++;
                DB::table('payments')->where('id', $row->id)->update(['number' => (string) $n]);
            }
        }

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('attachable_type'); // invoice | bill | quote | challan | credit_note | vendor_credit
            $table->unsignedBigInteger('attachable_id');
            $table->string('original_name');
            $table->string('path');
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('expense_lines');
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['number', 'bank_charges']);
        });
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn(['account_id', 'vendor_id', 'customer_id', 'bank_account_id', 'tax_treatment', 'place_of_supply', 'reference']);
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['order_number', 'terms', 'supply_date', 'salesperson', 'subject', 'terms_conditions']);
        });
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['order_number', 'permit_number', 'subject', 'terms_conditions']);
        });
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropColumn(['salesperson', 'subject', 'terms_conditions']);
        });
        Schema::table('delivery_challans', function (Blueprint $table) {
            $table->dropColumn(['challan_type', 'terms_conditions']);
        });
        Schema::table('credit_notes', function (Blueprint $table) {
            $table->dropColumn(['subject', 'terms_conditions']);
        });
    }
};
