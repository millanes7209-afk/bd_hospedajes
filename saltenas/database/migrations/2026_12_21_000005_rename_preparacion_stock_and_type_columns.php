<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('preparaciones')) {
            return;
        }

        if (Schema::hasColumn('preparaciones', 'stock_actual') && !Schema::hasColumn('preparaciones', 'stock')) {
            Schema::table('preparaciones', fn (Blueprint $table) => $table->renameColumn('stock_actual', 'stock'));
        } elseif (Schema::hasColumn('preparaciones', 'stock_actual') && Schema::hasColumn('preparaciones', 'stock')) {
            DB::table('preparaciones')->update(['stock' => DB::raw('stock_actual')]);
            Schema::table('preparaciones', fn (Blueprint $table) => $table->dropColumn('stock_actual'));
        } elseif (!Schema::hasColumn('preparaciones', 'stock')) {
            Schema::table('preparaciones', fn (Blueprint $table) => $table->decimal('stock', 12, 3)->default(0));
        }

        if (Schema::hasColumn('preparaciones', 'tipo_preparacion') && !Schema::hasColumn('preparaciones', 'tipo')) {
            Schema::table('preparaciones', fn (Blueprint $table) => $table->renameColumn('tipo_preparacion', 'tipo'));
        } elseif (Schema::hasColumn('preparaciones', 'tipo_preparacion') && Schema::hasColumn('preparaciones', 'tipo')) {
            DB::table('preparaciones')->update(['tipo' => DB::raw('tipo_preparacion')]);
            Schema::table('preparaciones', fn (Blueprint $table) => $table->dropColumn('tipo_preparacion'));
        } elseif (!Schema::hasColumn('preparaciones', 'tipo')) {
            Schema::table('preparaciones', fn (Blueprint $table) => $table->string('tipo', 30)->default('masa'));
        }

        $this->migrateLegacyTapaStock();

        foreach (['stock_tapas_38', 'stock_tapas_45'] as $column) {
            if (Schema::hasColumn('preparaciones', $column)) {
                Schema::table('preparaciones', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }

    private function migrateLegacyTapaStock(): void
    {
        if (!Schema::hasTable('gramajes_tapa') || !Schema::hasTable('preparacion_tapa_stock')) {
            return;
        }

        $gramajes = DB::table('gramajes_tapa')->get(['id', 'gramos']);
        foreach ([38 => 'stock_tapas_38', 45 => 'stock_tapas_45'] as $gramos => $column) {
            if (!Schema::hasColumn('preparaciones', $column)) {
                continue;
            }
            $gramaje = $gramajes->first(fn ($item) => (float) $item->gramos === (float) $gramos);
            if (!$gramaje) {
                continue;
            }
            $preparaciones = DB::table('preparaciones')->get(['id', $column]);
            foreach ($preparaciones as $preparacion) {
                DB::table('preparacion_tapa_stock')->insertOrIgnore([
                    'preparacion_id' => $preparacion->id,
                    'gramaje_id' => $gramaje->id,
                    'stock' => $preparacion->{$column} ?? 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('preparaciones')) {
            return;
        }

        foreach (['stock_tapas_38', 'stock_tapas_45'] as $column) {
            if (!Schema::hasColumn('preparaciones', $column)) {
                Schema::table('preparaciones', fn (Blueprint $table) => $table->decimal($column, 12, 3)->default(0));
            }
        }

        if (Schema::hasTable('gramajes_tapa') && Schema::hasTable('preparacion_tapa_stock')) {
            foreach ([38 => 'stock_tapas_38', 45 => 'stock_tapas_45'] as $gramos => $column) {
                $gramajeId = DB::table('gramajes_tapa')->where('gramos', $gramos)->value('id');
                if ($gramajeId) {
                    DB::table('preparaciones')->join('preparacion_tapa_stock', function ($join) use ($gramajeId) {
                        $join->on('preparaciones.id', '=', 'preparacion_tapa_stock.preparacion_id')
                            ->where('preparacion_tapa_stock.gramaje_id', '=', $gramajeId);
                    })->update([$column => DB::raw('preparacion_tapa_stock.stock')]);
                }
            }
        }

        if (Schema::hasColumn('preparaciones', 'stock') && !Schema::hasColumn('preparaciones', 'stock_actual')) {
            Schema::table('preparaciones', fn (Blueprint $table) => $table->renameColumn('stock', 'stock_actual'));
        }
        if (Schema::hasColumn('preparaciones', 'tipo') && !Schema::hasColumn('preparaciones', 'tipo_preparacion')) {
            Schema::table('preparaciones', fn (Blueprint $table) => $table->renameColumn('tipo', 'tipo_preparacion'));
        }
    }
};
