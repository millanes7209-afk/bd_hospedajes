<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('cierres_diarios')) {
            return;
        }

        $columns = array_values(array_filter(
            ['temp_min', 'temp_max'],
            fn (string $column): bool => Schema::hasColumn('cierres_diarios', $column)
        ));

        if ($columns) {
            Schema::table('cierres_diarios', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('cierres_diarios')) {
            return;
        }

        Schema::table('cierres_diarios', function (Blueprint $table): void {
            if (!Schema::hasColumn('cierres_diarios', 'temp_min')) {
                $table->decimal('temp_min', 5, 2)->nullable();
            }
            if (!Schema::hasColumn('cierres_diarios', 'temp_max')) {
                $table->decimal('temp_max', 5, 2)->nullable();
            }
        });
    }
};
