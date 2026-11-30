<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'registered_ip')) {
                $table->string('registered_ip', 45)->nullable()->after('remember_token');
            }

            if (! Schema::hasColumn('users', 'registered_country')) {
                $table->string('registered_country', 2)->nullable()->after('registered_ip');
            }

            if (! Schema::hasColumn('users', 'registered_vpn')) {
                $table->boolean('registered_vpn')->nullable()->after('registered_country');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $columns = [];
            foreach (['registered_ip', 'registered_country', 'registered_vpn'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $columns[] = $column;
                }
            }

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};

