<?php

namespace App\Http\Controllers;

use App\Models\Insumo;
use App\Models\InsumoMovimiento;
use App\Models\InsumoPrecioHistorial;
use App\Models\InsumoUnidad;
use App\Services\SchemaSyncService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InsumoController extends Controller
{
    public function index()
    {
        SchemaSyncService::ensureUpdatedColumns();

        $insumos = Insumo::with([
            'preciosHistorial' => function ($q) {
                $q->orderBy('vigente_desde', 'desc')->orderBy('id', 'desc');
            },
            'unidades',
        ])
        ->orderByRaw('CASE WHEN stock_actual > 0 THEN 0 ELSE 1 END')
        ->orderBy('nombre')
        ->get();

        $hoyBolivia = Carbon::now('America/La_Paz');
        $inicioMes = $hoyBolivia->copy()->startOfMonth()->format('Y-m-d');
        $finMes = $hoyBolivia->copy()->endOfMonth()->format('Y-m-d');

        $movimientos = InsumoMovimiento::with(['insumo', 'insumoDestino', 'usuario'])
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->take(60)
            ->get();

        $totalConsumoCasaMes = (float)InsumoMovimiento::where('tipo', 'consumo_casa')
            ->whereBetween('fecha', [$inicioMes, $finMes])
            ->sum('costo_estimado');

        $totalDanadoMes = (float)InsumoMovimiento::where('tipo', 'danado')
            ->whereBetween('fecha', [$inicioMes, $finMes])
            ->sum('costo_estimado');

        $insumosJson = $insumos->map(fn($i) => [
            'id' => $i->id,
            'nombre' => $i->nombre,
            'unidad_medida' => strtolower($i->unidad_medida),
            'stock_actual' => (float)$i->stock_actual,
            'ultimo_precio' => (float)$i->ultimo_precio,
            'precio_neto' => (float)$i->precio_neto,
            'rendimiento_porcentaje' => (float)($i->rendimiento_porcentaje ?? 100),
            'unidades' => $i->unidades->filter(fn($u) => !in_array(strtolower($u->nombre), ['caldito', 'calditos', 'cajita', 'cajitas', 'paquete', 'paquetes', 'paq'], true))->map(fn($u) => [
                'id' => $u->id,
                'nombre' => $u->nombre,
                'tipo' => $u->tipo ?? 'empaque',
                'factor_base' => (float)$u->factor_base,
                'nota' => $u->nota,
            ])->values(),
        ])->values();

        return view('insumos.index', compact(
            'insumos',
            'movimientos',
            'totalConsumoCasaMes',
            'totalDanadoMes',
            'insumosJson'
        ));
    }

    public function store(Request $request)
    {
        SchemaSyncService::ensureUpdatedColumns();

        foreach (['stock_actual', 'stock_minimo', 'rendimiento_porcentaje'] as $field) {
            if ($request->has($field)) {
                $request->merge([$field => str_replace(',', '.', (string)$request->input($field))]);
            }
        }

        $request->validate([
            'nombre' => 'required|string|max:255',
            'unidad_medida' => 'required|string|max:50',
            'stock_actual' => 'nullable|numeric|min:0',
            'stock_minimo' => 'nullable|numeric|min:0',
            'rendimiento_porcentaje' => 'nullable|numeric|min:1|max:100',
        ]);

        $nombre = trim($request->nombre);
        $existente = Insumo::whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)])->first();
        if ($existente) {
            return redirect()->route('insumos.index')
                ->with('warning', 'El insumo "' . strtoupper($nombre) . '" ya existe en el catálogo.');
        }

        $rend = $request->filled('rendimiento_porcentaje') ? (float)$request->rendimiento_porcentaje : 100.0;

        DB::transaction(function () use ($request, $nombre, $rend) {
            $insumo = Insumo::create([
                'nombre' => $nombre,
                'unidad_medida' => InsumoUnidad::normalizarNombre((string)$request->unidad_medida),
                'stock_actual' => $request->stock_actual ? (float)$request->stock_actual : 0,
                'stock_minimo' => $request->stock_minimo ? (float)$request->stock_minimo : 0,
                'rendimiento_porcentaje' => max(1, min(100, $rend)),
            ]);

            $this->syncUnidades($insumo, $request->input('unidades', []));
        });

        return redirect()->route('insumos.index')
            ->with('success', 'Insumo "' . strtoupper($nombre) . '" creado correctamente.');
    }

    public function update(Request $request, $id)
    {
        SchemaSyncService::ensureUpdatedColumns();

        foreach (['stock_actual', 'stock_minimo', 'rendimiento_porcentaje'] as $field) {
            if ($request->has($field)) {
                $request->merge([$field => str_replace(',', '.', (string)$request->input($field))]);
            }
        }

        $request->validate([
            'nombre' => 'required|string|max:255',
            'unidad_medida' => 'required|string|max:50',
            'stock_actual' => 'nullable|numeric|min:0',
            'stock_minimo' => 'nullable|numeric|min:0',
            'rendimiento_porcentaje' => 'nullable|numeric|min:1|max:100',
        ]);

        $insumo = Insumo::findOrFail($id);
        $nombre = trim($request->nombre);

        $duplicado = Insumo::whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)])
            ->where('id', '!=', $insumo->id)
            ->first();

        if ($duplicado) {
            return redirect()->route('insumos.index')
                ->with('error', 'Ya existe otro insumo con el nombre "' . strtoupper($nombre) . '".');
        }

        $rend = $request->filled('rendimiento_porcentaje')
            ? max(1, min(100, (float)$request->rendimiento_porcentaje))
            : (float)($insumo->rendimiento_porcentaje ?? 100);

        DB::transaction(function () use ($request, $insumo, $nombre, $rend) {
            $insumo->update([
                'nombre' => $nombre,
                'unidad_medida' => InsumoUnidad::normalizarNombre((string)$request->unidad_medida),
                'stock_actual' => $request->has('stock_actual') && $request->stock_actual !== '' ? (float)$request->stock_actual : $insumo->stock_actual,
                'stock_minimo' => $request->has('stock_minimo') && $request->stock_minimo !== '' ? (float)$request->stock_minimo : $insumo->stock_minimo,
                'rendimiento_porcentaje' => $rend,
            ]);

            if ($request->has('sync_unidades')) {
                $this->syncUnidades($insumo, $request->input('unidades', []));
            }
        });

        return redirect()->route('insumos.index')
            ->with('success', 'Insumo "' . strtoupper($insumo->nombre) . '" actualizado correctamente.');
    }

    /**
     * Conversión de lote Bruto -> Limpio (ej. Arveja en vaina -> Arveja pelada para refri).
     * Descuenta bruto, suma limpio, calcula y actualiza automáticamente el costo real/kg del limpio.
     */
    public function pelar(Request $request)
    {
        SchemaSyncService::ensureUpdatedColumns();

        foreach (['cantidad_bruta', 'cantidad_limpia'] as $f) {
            if ($request->has($f)) {
                $request->merge([$f => str_replace(',', '.', (string)$request->input($f))]);
            }
        }

        $request->validate([
            'insumo_bruto_id' => 'required|exists:insumos,id',
            'cantidad_bruta' => 'required|numeric|min:0.0001',
            'unidad_bruta' => 'nullable|string|max:60',
            'destino_modo' => 'required|in:existente,nuevo',
            'insumo_destino_id' => 'nullable|exists:insumos,id',
            'nuevo_destino_nombre' => 'nullable|string|max:255',
            'cantidad_limpia' => 'required|numeric|min:0.0001',
            'unidad_limpia' => 'nullable|string|max:60',
            'observacion' => 'nullable|string|max:255',
        ]);

        $bruto = Insumo::with(['preciosHistorial', 'unidades'])->findOrFail($request->insumo_bruto_id);
        $cantBruta = $bruto->convertirAUnidadBase((float)$request->cantidad_bruta, $request->unidad_bruta);

        if ($request->destino_modo === 'existente') {
            if (!$request->filled('insumo_destino_id')) {
                return redirect()->route('insumos.index')->with('error', 'Debes seleccionar el insumo limpio destino.');
            }
            if ((int)$request->insumo_destino_id === (int)$bruto->id) {
                return redirect()->route('insumos.index')->with('error', 'El insumo limpio destino debe ser diferente al insumo en bruto.');
            }
        } else {
            if (!trim((string)$request->nuevo_destino_nombre)) {
                return redirect()->route('insumos.index')->with('error', 'Debes escribir el nombre del nuevo insumo pelado/limpio.');
            }
        }

        $hoyBolivia = Carbon::now('America/La_Paz')->format('Y-m-d');
        $destino = null;
        $cantLimpia = 0;
        $nuevoPrecioLimpio = 0;
        $rendCalculado = null;

        DB::transaction(function () use ($request, $bruto, $cantBruta, $hoyBolivia, &$destino, &$cantLimpia, &$nuevoPrecioLimpio, &$rendCalculado) {
            if ($request->destino_modo === 'existente') {
                $destino = Insumo::with('unidades')->findOrFail($request->insumo_destino_id);
            } else {
                $nombreDest = trim($request->nuevo_destino_nombre);
                $destino = Insumo::with('unidades')->whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombreDest)])->first();
                if (!$destino) {
                    $destino = Insumo::create([
                        'nombre' => $nombreDest,
                        'unidad_medida' => InsumoUnidad::normalizarNombre((string)$bruto->unidad_medida),
                        'stock_actual' => 0,
                        'stock_minimo' => 0,
                        'rendimiento_porcentaje' => 100,
                    ]);
                }
            }

            $cantLimpia = $destino->convertirAUnidadBase((float)$request->cantidad_limpia, $request->unidad_limpia);

            // 1. Descontar stock del insumo en bruto
            $nuevoStockBruto = max(0, (float)$bruto->stock_actual - $cantBruta);
            $bruto->update(['stock_actual' => round($nuevoStockBruto, 6)]);

            // 2. Sumar stock al insumo limpio (100% útil porque ya está pelado)
            $destino->increment('stock_actual', round($cantLimpia, 6));

            // 3. Calcular y registrar costo real unitario del insumo limpio (4 decimales)
            $precioBruto = (float)$bruto->ultimo_precio;
            $costoLote = $cantBruta * $precioBruto;
            if ($costoLote > 0 && $cantLimpia > 0) {
                $nuevoPrecioLimpio = round($costoLote / $cantLimpia, 4);
                InsumoPrecioHistorial::create([
                    'insumo_id' => $destino->id,
                    'precio' => $nuevoPrecioLimpio,
                    'vigente_desde' => $hoyBolivia,
                    'created_at' => Carbon::now('America/La_Paz'),
                ]);
            }

            // 4. Actualizar % de rendimiento de referencia en el insumo bruto si comparten unidad base
            if (strtolower($bruto->unidad_medida) === strtolower($destino->unidad_medida) && $cantBruta > 0 && $cantLimpia <= $cantBruta) {
                $rendCalculado = round(($cantLimpia / $cantBruta) * 100, 2);
                if ($rendCalculado >= 1 && $rendCalculado <= 100) {
                    $bruto->update(['rendimiento_porcentaje' => $rendCalculado]);
                }
            }

            // 5. Guardar trazabilidad en insumo_movimientos (6 decimales)
            InsumoMovimiento::create([
                'fecha' => $hoyBolivia,
                'insumo_id' => $bruto->id,
                'insumo_destino_id' => $destino->id,
                'tipo' => 'pelado',
                'cantidad' => round($cantBruta, 6),
                'cantidad_destino' => round($cantLimpia, 6),
                'costo_estimado' => round($costoLote, 2),
                'observacion' => trim((string)$request->observacion) ?: ($rendCalculado ? "Rendimiento real: {$rendCalculado}%" : null),
                'user_id' => Auth::id(),
            ]);
        });

        $msgCosto = $nuevoPrecioLimpio > 0 ? " Costo real calculado: Bs. {$nuevoPrecioLimpio}/{$destino->unidad_medida}." : '';
        return redirect()->route('insumos.index')
            ->with('success', "¡Pelado registrado! -{$cantBruta} {$bruto->unidad_medida} de '{$bruto->nombre}' → +{$cantLimpia} {$destino->unidad_medida} de '{$destino->nombre}'.{$msgCosto}");
    }

    /**
     * Registrar salida diferenciada de insumo: Consumo en Casa vs. Dañado / Podrido.
     */
    public function registrarSalida(Request $request)
    {
        SchemaSyncService::ensureUpdatedColumns();

        if ($request->has('cantidad')) {
            $request->merge(['cantidad' => str_replace(',', '.', (string)$request->cantidad)]);
        }

        $request->validate([
            'insumo_id' => 'required|exists:insumos,id',
            'tipo' => 'required|in:consumo_casa,danado',
            'cantidad' => 'required|numeric|min:0.0001',
            'unidad_ingresada' => 'nullable|string|max:60',
            'observacion' => 'nullable|string|max:255',
        ]);

        $insumo = Insumo::with(['preciosHistorial', 'unidades'])->findOrFail($request->insumo_id);
        $cantBase = $insumo->convertirAUnidadBase((float)$request->cantidad, $request->unidad_ingresada);
        $hoyBolivia = Carbon::now('America/La_Paz')->format('Y-m-d');
        $costoEstimado = round($cantBase * (float)$insumo->ultimo_precio, 2);

        DB::transaction(function () use ($request, $insumo, $cantBase, $hoyBolivia, $costoEstimado) {
            $nuevoStock = max(0, (float)$insumo->stock_actual - $cantBase);
            $insumo->update(['stock_actual' => round($nuevoStock, 6)]);

            InsumoMovimiento::create([
                'fecha' => $hoyBolivia,
                'insumo_id' => $insumo->id,
                'tipo' => $request->tipo,
                'cantidad' => round($cantBase, 6),
                'costo_estimado' => $costoEstimado,
                'observacion' => trim((string)$request->observacion) ?: null,
                'user_id' => Auth::id(),
            ]);
        });

        $etiqueta = $request->tipo === 'consumo_casa' ? 'Consumo en Casa' : 'Dañado / Podrido';
        return redirect()->route('insumos.index')
            ->with('success', "Salida registrada ({$etiqueta}): -{$cantBase} {$insumo->unidad_medida} de '{$insumo->nombre}' (Valor est.: Bs. {$costoEstimado}).");
    }

    /**
     * Anular un movimiento (salida o pelado) y devolver los stocks afectados.
     */
    public function destroyMovimiento($id)
    {
        SchemaSyncService::ensureUpdatedColumns();

        $mov = InsumoMovimiento::with(['insumo', 'insumoDestino'])->findOrFail($id);

        DB::transaction(function () use ($mov) {
            if ($mov->insumo && (float)$mov->cantidad > 0) {
                $mov->insumo->increment('stock_actual', (float)$mov->cantidad);
            }
            if ($mov->tipo === 'pelado' && $mov->insumoDestino && (float)$mov->cantidad_destino > 0) {
                $nuevoDest = max(0, (float)$mov->insumoDestino->stock_actual - (float)$mov->cantidad_destino);
                $mov->insumoDestino->update(['stock_actual' => $nuevoDest]);
            }
            $mov->delete();
        });

        return redirect()->route('insumos.index')
            ->with('success', 'Movimiento anulado y stock restaurado correctamente.');
    }

    public function destroy($id)
    {
        SchemaSyncService::ensureUpdatedColumns();

        $insumo = Insumo::findOrFail($id);

        $enRecetasVar = Schema::hasTable('variante_receta') ? DB::table('variante_receta')->where('insumo_id', $insumo->id)->count() : 0;
        $enRecetasPrep = Schema::hasTable('preparacion_receta') ? DB::table('preparacion_receta')->where('insumo_id', $insumo->id)->count() : 0;
        $enCompras = 0;
        if (Schema::hasTable('compra_detalle')) {
            $enCompras = DB::table('compra_detalle')->where('insumo_id', $insumo->id)->count();
        } elseif (Schema::hasTable('compra_detalles')) {
            $enCompras = DB::table('compra_detalles')->where('insumo_id', $insumo->id)->count();
        }

        if ($enRecetasVar > 0 || $enRecetasPrep > 0 || $enCompras > 0) {
            return redirect()->route('insumos.index')
                ->with('error', 'No se puede eliminar "' . strtoupper($insumo->nombre) . '" porque está en uso (' . ($enRecetasVar + $enRecetasPrep) . ' recetas y ' . $enCompras . ' compras asociadas). Puedes editar su nombre o stock en vez de borrarlo.');
        }

        $nombre = $insumo->nombre;
        $insumo->delete();

        return redirect()->route('insumos.index')
            ->with('success', 'Insumo "' . strtoupper($nombre) . '" eliminado correctamente.');
    }

    /**
     * Sincroniza las presentaciones / equivalencias personalizadas de un insumo
     * (ej. Gelatina: 1 sobre = 15 g).
     */
    private function syncUnidades(Insumo $insumo, $unidadesInput): void
    {
        if (!is_array($unidadesInput)) {
            $unidadesInput = [];
        }

        $baseNorm = InsumoUnidad::normalizarNombre((string)$insumo->unidad_medida);
        InsumoUnidad::where('insumo_id', $insumo->id)->delete();

        $guardados = [];
        foreach ($unidadesInput as $u) {
            if (!is_array($u)) continue;
            $nombreRaw = trim((string)($u['nombre'] ?? ''));
            $nombreNorm = InsumoUnidad::normalizarNombre($nombreRaw);
            $equivValor = (float)str_replace(',', '.', (string)($u['equiv_valor'] ?? $u['factor_base'] ?? 0));
            $equivUnidad = trim((string)($u['equiv_unidad'] ?? ''));
            $tipo = in_array($u['tipo'] ?? 'empaque', ['empaque', 'cocina'], true) ? $u['tipo'] : 'empaque';
            $nota = trim((string)($u['nota'] ?? '')) ?: null;

            if ($nombreNorm === '' || $nombreNorm === $baseNorm || $equivValor <= 0) {
                continue;
            }
            if (isset($guardados[$nombreNorm])) {
                continue;
            }

            // Convertir el valor de equivalencia a la unidad base (ej. 15 g -> 0.015 kg; 4 g -> 0.000087 quintal)
            $factorBase = $equivUnidad !== ''
                ? $this->convertirUnidadEstandar($equivValor, $equivUnidad, $baseNorm)
                : $equivValor;

            if ($factorBase <= 0) {
                continue;
            }

            InsumoUnidad::create([
                'insumo_id' => $insumo->id,
                'nombre' => $nombreNorm,
                'tipo' => $tipo,
                'factor_base' => round($factorBase, 6),
                'nota' => $nota,
            ]);

            $guardados[$nombreNorm] = true;
        }
    }

    private function convertirUnidadEstandar(float $cantidad, string $unidadOrigen, string $unidadBase): float
    {
        $ing = InsumoUnidad::normalizarNombre($unidadOrigen);
        $base = InsumoUnidad::normalizarNombre($unidadBase);
        if ($ing === '' || $ing === $base) {
            return $cantidad;
        }

        $pesoKg = ['kg' => 1.0, 'g' => 0.001, 'libra' => 0.5, 'cuartilla' => 2.875, 'arroba' => 11.5, 'quintal' => 46.0];
        if (isset($pesoKg[$ing], $pesoKg[$base])) {
            return $cantidad * ($pesoKg[$ing] / $pesoKg[$base]);
        }

        $volLt = ['litro' => 1.0, 'ml' => 0.001];
        if (isset($volLt[$ing], $volLt[$base])) {
            return $cantidad * ($volLt[$ing] / $volLt[$base]);
        }

        $contU = ['unidad' => 1.0, 'docena' => 12.0, 'maple' => 30.0];
        if (isset($contU[$ing], $contU[$base])) {
            return $cantidad * ($contU[$ing] / $contU[$base]);
        }

        return $cantidad;
    }

    private function normalizarCantidad(float $cantidad, ?string $unidadIngresada, string $unidadBase): float
    {
        return $this->convertirUnidadEstandar($cantidad, (string)$unidadIngresada, $unidadBase);
    }
}
