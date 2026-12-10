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
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('crystallium_bonus')->default(false);
        });
        Schema::create('artifact_draws', function (Blueprint $table) {
            $table->uuid('commander_id')->primary();
            $table->date('drawn_on');
            $table->timestamps();
        });

        Schema::create('artifact_holdings', function (Blueprint $table) {
            $table->id();
            $table->uuid('commander_id');
            $table->unsignedBigInteger('user_id');
            $table->foreignId('universe_id')->constrained()->cascadeOnDelete();
            $table->string('artifact_key');
            $table->timestamps();
            $table->foreign(['user_id', 'universe_id'])->references(['id', 'universe_id'])->on('users')->cascadeOnDelete();
            $table->unique(['universe_id', 'artifact_key']);
            $table->unique('commander_id');
        });

        Schema::create('artifact_effects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->foreignId('universe_id')->constrained()->cascadeOnDelete();
            $table->string('artifact_key');
            $table->string('target')->default('');
            $table->timestamps();
            $table->foreign(['user_id', 'universe_id'])->references(['id', 'universe_id'])->on('users')->cascadeOnDelete();
            $table->unique(['user_id', 'artifact_key', 'target']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('artifact_effects');
        Schema::dropIfExists('artifact_holdings');
        Schema::dropIfExists('artifact_draws');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('crystallium_bonus');
        });
    }
};
