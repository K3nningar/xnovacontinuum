<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('planets', function (Blueprint $table) {
            $table->unsignedSmallInteger('excavator_level')->default(0);
            $table->unsignedSmallInteger('particle_accelerator_level')->default(0);
        });
        Schema::table('planet_building_queues', function (Blueprint $table) {
            $table->unsignedSmallInteger('building_code')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('planets')->where('excavator_level', '>', 0)->orWhere('particle_accelerator_level', '>', 0)->exists()
            || DB::table('planet_building_queues')->whereNull('building_code')->exists()) {
            throw new RuntimeException('Cannot roll back while extension buildings or their construction queues exist.');
        }
        Schema::table('planet_building_queues', function (Blueprint $table) {
            $table->unsignedSmallInteger('building_code')->nullable(false)->change();
        });
        Schema::table('planets', function (Blueprint $table) {
            $table->dropColumn(['excavator_level', 'particle_accelerator_level']);
        });
    }
};
