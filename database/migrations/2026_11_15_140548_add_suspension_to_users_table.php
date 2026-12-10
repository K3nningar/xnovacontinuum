<?php

/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.4.0-alpha
 * Revision : 34ddc84
 * Description : Defines database schema changes for 2026_11_15_140548_add_suspension_to_users_table.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('suspended_until')->nullable();
            $table->string('suspension_reason', 255)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['suspended_until', 'suspension_reason']);
        });
    }
};
