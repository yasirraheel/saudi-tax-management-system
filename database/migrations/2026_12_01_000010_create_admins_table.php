<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Platform admins live in their own table with their own auth guard,
     * fully separate from company users, so an admin and a company user
     * can be signed in at the same time in one browser.
     */
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        // Move any existing platform admin rows out of the users table.
        if (Schema::hasTable('users')) {
            $rows = DB::table('users')->where('role', 'Super Admin')->whereNull('company_id')->get();
            foreach ($rows as $row) {
                DB::table('admins')->insert([
                    'name' => $row->name, 'email' => $row->email, 'password' => $row->password,
                    'created_at' => $row->created_at, 'updated_at' => $row->updated_at,
                ]);
            }
            DB::table('users')->where('role', 'Super Admin')->whereNull('company_id')->delete();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admins');
    }
};
