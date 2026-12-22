<?php

namespace App\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SchemaSyncService
{
    protected static bool $checked = false;

    /**
     * Asegura en tiempo de ejecución que cierres_diarios y boveda_movimientos
     * tengan las columnas dinero_efectivo, dinero_qr, estado y origen en producción.
     */
    public static function ensureUpdatedColumns(): void
    {
        if (self::$checked) {
            return;
        }
        self::$checked = true;

        if (Schema::hasTable('boveda_movimientos')) {
            self::addColumnSafe('boveda_movimientos', 'dinero_efectivo', function (Blueprint $table) {
                $table->decimal('dinero_efectivo', 10, 2)->default(0);
            });
            self::addColumnSafe('boveda_movimientos', 'dinero_qr', function (Blueprint $table) {
                $table->decimal('dinero_qr', 10, 2)->default(0);
            });
        }

        if (Schema::hasTable('insumos')) {
            self::addColumnSafe('insumos', 'stock_actual', function (Blueprint $table) {
                $table->decimal('stock_actual', 12, 3)->default(0);
            });
            self::addColumnSafe('insumos', 'stock_minimo', function (Blueprint $table) {
                $table->decimal('stock_minimo', 12, 3)->default(0);
            });
            self::addColumnSafe('insumos', 'rendimiento_porcentaje', function (Blueprint $table) {
                $table->decimal('rendimiento_porcentaje', 5, 2)->default(100);
            });
            try {
                DB::statement("ALTER TABLE insumos MODIFY COLUMN stock_actual DECIMAL(14, 6) NOT NULL DEFAULT 0.000000");
                DB::statement("ALTER TABLE insumos MODIFY COLUMN stock_minimo DECIMAL(14, 6) NOT NULL DEFAULT 0.000000");
                DB::statement("UPDATE insumos SET rendimiento_porcentaje = 100 WHERE rendimiento_porcentaje IS NULL OR rendimiento_porcentaje <= 0");
            } catch (\Throwable $e) {}
        }

        try {
            if (!Schema::hasTable('insumo_unidades')) {
                Schema::create('insumo_unidades', function (Blueprint $table) {
                    $table->id();
                    $table->foreignId('insumo_id')->constrained('insumos')->onDelete('cascade');
                    $table->string('nombre', 60);
                    $table->string('tipo', 20)->default('empaque'); // empaque, cocina
                    $table->decimal('factor_base', 14, 6);
                    $table->string('nota', 120)->nullable();
                    $table->timestamps();
                    $table->unique(['insumo_id', 'nombre']);
                });
            }
        } catch (\Throwable $e) {}

        if (Schema::hasTable('insumo_precios_historial')) {
            try {
                DB::statement("ALTER TABLE insumo_precios_historial MODIFY COLUMN precio DECIMAL(12, 4) NOT NULL DEFAULT 0.0000");
            } catch (\Throwable $e) {}
        }

        try {
            if (!Schema::hasTable('insumo_movimientos')) {
                Schema::create('insumo_movimientos', function (Blueprint $table) {
                    $table->id();
                    $table->date('fecha');
                    $table->foreignId('insumo_id')->constrained('insumos')->onDelete('cascade');
                    $table->unsignedBigInteger('insumo_destino_id')->nullable();
                    $table->string('tipo', 30); // consumo_casa, danado, pelado
                    $table->decimal('cantidad', 14, 6)->default(0);
                    $table->decimal('cantidad_destino', 14, 6)->nullable();
                    $table->decimal('costo_estimado', 10, 2)->default(0);
                    $table->string('observacion', 255)->nullable();
                    $table->unsignedBigInteger('user_id')->nullable();
                    $table->timestamps();
                });
            } else {
                try {
                    DB::statement("ALTER TABLE insumo_movimientos MODIFY COLUMN cantidad DECIMAL(14, 6) NOT NULL DEFAULT 0.000000");
                    DB::statement("ALTER TABLE insumo_movimientos MODIFY COLUMN cantidad_destino DECIMAL(14, 6) NULL");
                } catch (\Throwable $e) {}
            }
        } catch (\Throwable $e) {}

        if (Schema::hasTable('compra_detalle')) {
            try {
                DB::statement("ALTER TABLE compra_detalle MODIFY COLUMN cantidad DECIMAL(14, 6) NOT NULL DEFAULT 0.000000");
                DB::statement("ALTER TABLE compra_detalle MODIFY COLUMN precio_unitario DECIMAL(12, 4) NOT NULL DEFAULT 0.0000");
            } catch (\Throwable $e) {}
        }

        if (Schema::hasTable('compras')) {
            self::addColumnSafe('compras', 'metodo_pago', function (Blueprint $table) {
                $table->string('metodo_pago', 20)->default('efectivo');
            });
            self::addColumnSafe('compras', 'proveedor', function (Blueprint $table) {
                $table->string('proveedor', 100)->nullable();
            });
            self::addColumnSafe('compras', 'comprobante_nro', function (Blueprint $table) {
                $table->string('comprobante_nro', 50)->nullable();
            });
        }

        if (Schema::hasTable('cierres_diarios')) {
            self::addColumnSafe('cierres_diarios', 'dinero_efectivo', function (Blueprint $table) {
                $table->decimal('dinero_efectivo', 10, 2)->default(0);
            });
            self::addColumnSafe('cierres_diarios', 'dinero_qr', function (Blueprint $table) {
                $table->decimal('dinero_qr', 10, 2)->default(0);
            });
            self::addColumnSafe('cierres_diarios', 'estado', function (Blueprint $table) {
                $table->enum('estado', ['pendiente', 'aprobado', 'rechazado'])->default('aprobado');
            });
            self::addColumnSafe('cierres_diarios', 'origen', function (Blueprint $table) {
                $table->enum('origen', ['manual', 'remoto'])->default('manual');
            });
        }

        if (Schema::hasTable('carritos')) {
            self::addColumnSafe('carritos', 'subdominio', function (Blueprint $table) {
                $table->string('subdominio')->nullable();
            });
        }

        if (Schema::hasTable('preparaciones')) {
            self::addColumnSafe('preparaciones', 'stock_actual', function (Blueprint $table) {
                $table->decimal('stock_actual', 12, 3)->default(0);
            });
            self::addColumnSafe('preparaciones', 'tipo_preparacion', function (Blueprint $table) {
                $table->string('tipo_preparacion', 30)->default('masa');
            });
            try {
                DB::statement("UPDATE preparaciones SET tipo_preparacion = 'masa' WHERE tipo_preparacion IS NULL OR tipo_preparacion = ''");
            } catch (\Throwable $e) {}
        }

        try {
            if (!Schema::hasTable('variantes_saltena')) {
                Schema::create('variantes_saltena', function (Blueprint $table) {
                    $table->id();
                    $table->string('nombre');
                    $table->decimal('precio_venta', 10, 2)->default(0);
                    $table->boolean('activo')->default(true);
                    $table->decimal('stock_armadas', 10, 2)->default(0);
                    $table->decimal('stock_listas', 10, 2)->default(0);
                    $table->timestamps();
                });
            } else {
                self::addColumnSafe('variantes_saltena', 'activo', function (Blueprint $table) {
                    $table->boolean('activo')->default(true);
                });
                self::addColumnSafe('variantes_saltena', 'precio_venta', function (Blueprint $table) {
                    $table->decimal('precio_venta', 10, 2)->default(0);
                });
                self::addColumnSafe('variantes_saltena', 'stock_armadas', function (Blueprint $table) {
                    $table->decimal('stock_armadas', 10, 2)->default(0);
                });
                self::addColumnSafe('variantes_saltena', 'stock_listas', function (Blueprint $table) {
                    $table->decimal('stock_listas', 10, 2)->default(0);
                });
            }
        } catch (\Throwable $e) {
            // Ignorar
        }

        try {
            if (!Schema::hasTable('produccion_tandas')) {
                Schema::create('produccion_tandas', function (Blueprint $table) {
                    $table->id();
                    $table->date('fecha');
                    $table->foreignId('preparacion_id')->constrained('preparaciones')->onDelete('cascade');
                    $table->decimal('tandas', 8, 2)->default(1);
                    $table->decimal('cantidad_producida', 12, 3)->default(0);
                    $table->decimal('costo_total', 10, 2)->default(0);
                    $table->text('observaciones')->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {}

        try {
            if (!Schema::hasTable('produccion_armados')) {
                Schema::create('produccion_armados', function (Blueprint $table) {
                    $table->id();
                    $table->date('fecha');
                    $table->foreignId('variante_id')->constrained('variantes_saltena')->onDelete('cascade');
                    $table->decimal('cantidad_armada', 10, 2)->default(0);
                    $table->foreignId('tapa_preparacion_id')->nullable()->constrained('preparaciones')->onDelete('set null');
                    $table->decimal('tapas_usadas', 10, 2)->default(0);
                    $table->foreignId('jigote_preparacion_id')->nullable()->constrained('preparaciones')->onDelete('set null');
                    $table->decimal('jigote_porciones_usadas', 10, 2)->default(0);
                    $table->decimal('costo_total_armado', 10, 2)->default(0);
                    $table->decimal('merma_tapas', 10, 2)->default(0);
                    $table->longText('insumos_descontados_json')->nullable();
                    $table->text('observaciones')->nullable();
                    $table->timestamps();
                });
            } else {
                self::addColumnSafe('produccion_armados', 'merma_tapas', function (Blueprint $table) {
                    $table->decimal('merma_tapas', 10, 2)->default(0);
                });
                self::addColumnSafe('produccion_armados', 'insumos_descontados_json', function (Blueprint $table) {
                    $table->longText('insumos_descontados_json')->nullable();
                });
            }
        } catch (\Throwable $e) {}

        try {
            if (!Schema::hasTable('variante_receta')) {
                Schema::create('variante_receta', function (Blueprint $table) {
                    $table->id();
                    $table->foreignId('variante_id')->constrained('variantes_saltena')->onDelete('cascade');
                    $table->enum('tipo_componente', ['insumo', 'preparacion']);
                    $table->foreignId('insumo_id')->nullable()->constrained('insumos')->onDelete('cascade');
                    $table->foreignId('preparacion_id')->nullable()->constrained('preparaciones')->onDelete('cascade');
                    $table->decimal('cantidad_usada', 10, 4)->default(0);
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {
            // Ignorar
        }

        try {
            if (!Schema::hasTable('carrito_turnos_vivos')) {
                Schema::create('carrito_turnos_vivos', function (Blueprint $table) {
                    $table->id();
                    $table->foreignId('carrito_id')->unique()->constrained('carritos')->onDelete('cascade');
                    $table->unsignedBigInteger('turno_remoto_id')->nullable();
                    $table->string('estado', 20)->default('cerrado');
                    $table->boolean('stock_aceptado')->default(false);
                    $table->date('fecha')->nullable();
                    $table->timestamp('abierto_at')->nullable();
                    $table->timestamp('cerrado_at')->nullable();
                    $table->integer('total_enviadas')->default(0);
                    $table->integer('total_vendidas')->default(0);
                    $table->integer('total_restantes')->default(0);
                    $table->decimal('dinero_total', 10, 2)->default(0);
                    $table->decimal('dinero_efectivo', 10, 2)->default(0);
                    $table->decimal('dinero_qr', 10, 2)->default(0);
                    $table->longText('desglose_variedades')->nullable();
                    $table->timestamp('ultima_actualizacion_pos')->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {
            // Ignorar si ya existe por petición concurrente
        }

        try {
            if (!Schema::hasTable('variante_precios_historial')) {
                Schema::create('variante_precios_historial', function (Blueprint $table) {
                    $table->id();
                    $table->foreignId('variante_id')->constrained('variantes_saltena')->onDelete('cascade');
                    $table->decimal('precio_anterior', 10, 2)->nullable();
                    $table->decimal('precio_nuevo', 10, 2)->default(0);
                    $table->unsignedBigInteger('user_id')->nullable();
                    $table->string('motivo', 255)->nullable();
                    $table->timestamps();
                });
            }

            if (Schema::hasTable('variantes_saltena') && Schema::hasTable('variante_precios_historial')) {
                $sinHistorial = DB::table('variantes_saltena')
                    ->leftJoin('variante_precios_historial', 'variantes_saltena.id', '=', 'variante_precios_historial.variante_id')
                    ->whereNull('variante_precios_historial.id')
                    ->select('variantes_saltena.id', 'variantes_saltena.precio_venta', 'variantes_saltena.created_at')
                    ->get();

                foreach ($sinHistorial as $v) {
                    DB::table('variante_precios_historial')->insert([
                        'variante_id' => $v->id,
                        'precio_anterior' => null,
                        'precio_nuevo' => $v->precio_venta,
                        'user_id' => null,
                        'motivo' => 'Precio base registrado',
                        'created_at' => $v->created_at ?? now(),
                        'updated_at' => $v->created_at ?? now(),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Ignorar
        }

        try {
            if (Schema::hasTable('preparacion_receta')) {
                $col = DB::selectOne("
                    SELECT NUMERIC_SCALE
                    FROM INFORMATION_SCHEMA.COLUMNS
                    WHERE TABLE_SCHEMA = DATABASE()
                      AND TABLE_NAME = 'preparacion_receta'
                      AND COLUMN_NAME = 'cantidad_usada'
                ");
                if ($col && (int) ($col->NUMERIC_SCALE ?? 0) < 6) {
                    DB::statement("ALTER TABLE `preparacion_receta` MODIFY COLUMN `cantidad_usada` DECIMAL(14,6) NOT NULL DEFAULT 0.000000");
                }
                self::addColumnSafe('preparacion_receta', 'cantidad_ingresada', function (Blueprint $table) {
                    $table->decimal('cantidad_ingresada', 12, 4)->nullable();
                });
                self::addColumnSafe('preparacion_receta', 'unidad_ingresada', function (Blueprint $table) {
                    $table->string('unidad_ingresada', 60)->nullable();
                });
                self::addColumnSafe('preparacion_receta', 'modo_calculo', function (Blueprint $table) {
                    $table->string('modo_calculo', 20)->default('cantidad');
                });
                self::addColumnSafe('preparacion_receta', 'monto_fijo_bs', function (Blueprint $table) {
                    $table->decimal('monto_fijo_bs', 10, 4)->nullable();
                });
            }
        } catch (\Throwable $e) {
            // Ignorar si ya tiene precisión suficiente o no aplica en el motor actual
        }

        try {
            if (!Schema::hasTable('sessions')) {
                Schema::create('sessions', function (Blueprint $table) {
                    $table->string('id')->primary();
                    $table->foreignId('user_id')->nullable()->index();
                    $table->string('ip_address', 45)->nullable();
                    $table->text('user_agent')->nullable();
                    $table->longText('payload');
                    $table->integer('last_activity')->index();
                });
            }
        } catch (\Throwable $e) {
            // Ignorar si ya existe por petición concurrente
        }

        // Separar existencias de tapas y guardar el gramaje elegido por variante.
        if (Schema::hasTable('preparaciones')) {
            self::addColumnSafe('preparaciones', 'stock_tapas_45', function (Blueprint $table) {
                $table->decimal('stock_tapas_45', 12, 3)->default(0);
            });
            self::addColumnSafe('preparaciones', 'stock_tapas_38', function (Blueprint $table) {
                $table->decimal('stock_tapas_38', 12, 3)->default(0);
            });
        }
        if (Schema::hasTable('produccion_tandas')) {
            self::addColumnSafe('produccion_tandas', 'cantidad_tapas_45', function (Blueprint $table) {
                $table->decimal('cantidad_tapas_45', 12, 3)->default(0);
            });
            self::addColumnSafe('produccion_tandas', 'cantidad_tapas_38', function (Blueprint $table) {
                $table->decimal('cantidad_tapas_38', 12, 3)->default(0);
            });
        }
        if (Schema::hasTable('variante_receta')) {
            self::addColumnSafe('variante_receta', 'gramos_por_tapa', function (Blueprint $table) {
                $table->decimal('gramos_por_tapa', 6, 2)->nullable();
            });
            try {
                DB::statement("UPDATE variante_receta vr JOIN preparaciones p ON p.id = vr.preparacion_id SET vr.gramos_por_tapa = 45 WHERE vr.tipo_componente = 'preparacion' AND p.tipo_preparacion = 'masa' AND vr.gramos_por_tapa IS NULL");
            } catch (\Throwable $e) {}
        }
        if (Schema::hasTable('produccion_armados')) {
            self::addColumnSafe('produccion_armados', 'gramos_tapa', function (Blueprint $table) {
                $table->decimal('gramos_tapa', 6, 2)->nullable();
            });
            try {
                DB::statement("UPDATE produccion_armados pa JOIN preparaciones p ON p.id = pa.tapa_preparacion_id SET pa.gramos_tapa = 45 WHERE p.tipo_preparacion = 'masa' AND pa.gramos_tapa IS NULL");
            } catch (\Throwable $e) {}
        }

        self::ensureFlexibleTapaTables();
        if (Schema::hasTable('variantes_saltena') && !Schema::hasTable('produccion_horneados')) {
            Schema::create('produccion_horneados', function (Blueprint $table) {
                $table->id(); $table->date('fecha'); $table->foreignId('variante_id')->constrained('variantes_saltena')->cascadeOnDelete();
                $table->unsignedInteger('cantidad_entrada'); $table->unsignedInteger('cantidad_buenas')->default(0);
                $table->unsignedInteger('cantidad_malas')->default(0); $table->unsignedInteger('cantidad_regresadas_crudas')->default(0);
                $table->string('observaciones',500)->nullable(); $table->timestamps();
            });
        }


        try {
            if (!Schema::hasTable('cache')) {
                Schema::create('cache', function (Blueprint $table) {
                    $table->string('key')->primary();
                    $table->mediumText('value');
                    $table->integer('expiration')->index();
                });
            }
            if (!Schema::hasTable('cache_locks')) {
                Schema::create('cache_locks', function (Blueprint $table) {
                    $table->string('key')->primary();
                    $table->string('owner');
                    $table->integer('expiration')->index();
                });
            }
        } catch (\Throwable $e) {
            // Ignorar si ya existe por petición concurrente
        }
    }

    protected static function ensureFlexibleTapaTables(): void
    {
        if (!Schema::hasTable('gramajes_tapa')) {
            Schema::create('gramajes_tapa', function (Blueprint $table) {
                $table->id(); $table->decimal('gramos', 6, 2)->unique(); $table->boolean('activo')->default(true); $table->timestamps();
            });
        }
        $crearStockTapas = !Schema::hasTable('preparacion_tapa_stock');
        if ($crearStockTapas) {
            Schema::create('preparacion_tapa_stock', function (Blueprint $table) {
                $table->id(); $table->foreignId('preparacion_id')->constrained('preparaciones')->cascadeOnDelete();
                $table->foreignId('gramaje_id')->constrained('gramajes_tapa'); $table->decimal('stock', 12, 3)->default(0); $table->timestamps();
                $table->unique(['preparacion_id','gramaje_id']);
            });
        }
        $crearDetalleTandas = !Schema::hasTable('produccion_tanda_tapas');
        if ($crearDetalleTandas) {
            Schema::create('produccion_tanda_tapas', function (Blueprint $table) {
                $table->id(); $table->foreignId('produccion_tanda_id')->constrained('produccion_tandas')->cascadeOnDelete();
                $table->foreignId('gramaje_id')->constrained('gramajes_tapa'); $table->decimal('cantidad', 12, 3)->default(0); $table->timestamps();
                $table->unique(['produccion_tanda_id','gramaje_id']);
            });
        }
        foreach ([38,45] as $gramos) DB::table('gramajes_tapa')->insertOrIgnore(['gramos'=>$gramos,'activo'=>1,'created_at'=>now(),'updated_at'=>now()]);
        $ids = DB::table('gramajes_tapa')->get(['id','gramos'])->mapWithKeys(fn($row) => [(int)round((float)$row->gramos) => $row->id]);
        if ($crearStockTapas && Schema::hasTable('preparaciones') && Schema::hasColumn('preparaciones','stock_tapas_38')) {
            foreach (DB::table('preparaciones')->get(['id','stock_tapas_38','stock_tapas_45']) as $prep) {
                foreach ([38=>'stock_tapas_38',45=>'stock_tapas_45'] as $g=>$col) DB::table('preparacion_tapa_stock')->insertOrIgnore(['preparacion_id'=>$prep->id,'gramaje_id'=>$ids[$g],'stock'=>$prep->{$col} ?? 0,'created_at'=>now(),'updated_at'=>now()]);
            }
        }
        if ($crearDetalleTandas && Schema::hasTable('produccion_tandas') && Schema::hasColumn('produccion_tandas','cantidad_tapas_38')) {
            foreach (DB::table('produccion_tandas')->get(['id','cantidad_tapas_38','cantidad_tapas_45']) as $tanda) {
                foreach ([38=>'cantidad_tapas_38',45=>'cantidad_tapas_45'] as $g=>$col) if ((float)($tanda->{$col} ?? 0)>0) DB::table('produccion_tanda_tapas')->insertOrIgnore(['produccion_tanda_id'=>$tanda->id,'gramaje_id'=>$ids[$g],'cantidad'=>$tanda->{$col},'created_at'=>now(),'updated_at'=>now()]);
            }
        }
    }

    protected static function addColumnSafe(string $tableName, string $columnName, \Closure $definition): void
    {
        try {
            if (!Schema::hasColumn($tableName, $columnName)) {
                Schema::table($tableName, $definition);
            }
        } catch (\Throwable $e) {
            // Ignorar si ya fue agregada por una petición concurrente o migración previa
        }
    }
}
