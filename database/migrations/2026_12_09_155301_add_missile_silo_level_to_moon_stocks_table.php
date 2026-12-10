<?php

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
        Schema::table('moon_stocks', function (Blueprint $table) {
            $table->unsignedSmallInteger('missile_silo_level')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('moon_stocks', function (Blueprint $table) {
            $table->dropColumn('missile_silo_level');
        });
    }
};
