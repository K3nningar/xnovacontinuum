<?php

/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.4.0-alpha
 * Revision : 34ddc84
 * Description : Defines database schema changes for 2026_10_29_015533_add_universe_id_to_planets_table.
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
        Schema::table('planets', function (Blueprint $table) {
            $table->index(['universe_id', 'galaxy', 'system']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('planets', function (Blueprint $table) {
            $table->dropIndex(['universe_id', 'galaxy', 'system']);
        });
    }
};
