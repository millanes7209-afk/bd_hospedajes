<?php

namespace App\Http\Controllers;

use App\Models\Insumo;
use App\Models\Preparacion;
use App\Models\ProduccionArmado;
use App\Models\ProduccionTanda;
use App\Models\VarianteSaltena;
use App\Services\SchemaSyncService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProduccionController extends Controller
{
    public function index(Request $request)
    {
        SchemaSyncService::ensureUpdatedColumns();

        $tab = $request->get('tab', 'tandas');
        if (!in_array($tab, ['tandas', 'armado', 'historial'])) {
            $tab = 'tandas';
        }

        // Preparaciones separadas estrictamente por tipo_preparacion (stock disponible primero)
        $preparaciones = Preparacion::with(['receta.insumo.preciosHistorial'])
            ->orderByRaw('CASE WHEN stock_actual > 0 THEN 0 ELSE 1 END')
            ->orderBy('nombre')
            ->get();

        $masas = $preparaciones->filter(fn($p) => strtolower($p->tipo_preparacion ?? 'masa') === 'masa')->values();
        $jigotes = $preparaciones->filter(fn($p) => strtolower($p->tipo_preparacion ?? 'masa') === 'jigote')->values();

        $variantes = VarianteSaltena::with(['recetas.insumo.preciosHistorial'])
            ->where('activo', true)
            ->orderByRaw('CASE WHEN stock_armadas > 0 THEN 0 ELSE 1 END')
            ->orderBy('nombre')
            ->get();

        $insumos = Insumo::orderByRaw('CASE WHEN stock_actual > 0 THEN 0 ELSE 1 END')->orderBy('nombre')->get();

        // Métricas de Stock Actual en Cocina
        $totalTapasStock = $masas->sum('stock_actual');
        $totalJigoteStock = $jigotes->sum('stock_actual');
        $totalSaltenasArmadas = $variantes->sum('stock_armadas');

        // Historiales recientes
        $historialTandas = ProduccionTanda::with('preparacion')->orderByDesc('fecha')->orderByDesc('id')->take(30)->get();
        $historialArmados = ProduccionArmado::with(['variante', 'tapaPreparacion', 'jigotePreparacion'])->orderByDesc('fecha')->orderByDesc('id')->take(30)->get();

        // Datos JSON para modales reactivos (Alpine.js)
        $preparacionesJson = $preparaciones->map(fn($p) => [
            'id' => $p->id,
            'nombre' => $p->nombre,
            'tipo_preparacion' => strtolower($p->tipo_preparacion ?? 'masa'),
            'rinde_cantidad' => (float)$p->rinde_cantidad,
            'stock_actual' => (float)$p->stock_actual,
            'costo_unitario' => (float)$p->costoEnFecha(),
            'costo_total_lote' => (float)$p->costoTotalLote(),
            'receta' => $p->receta->map(fn($r) => [
                'insumo_id' => $r->insumo_id,
                'insumo_nombre' => $r->insumo->nombre ?? 'Insumo',
                'unidad' => strtolower($r->insumo->unidad_medida ?? 'kg'),
                'modo_calculo' => $r->modo_calculo ?? 'cantidad',
                'monto_fijo_bs' => $r->esPorMontoBs() ? (float)($r->monto_fijo_bs ?? 0) : null,
                'cantidad_ingresada' => $r->cantidad_ingresada !== null ? (float)$r->cantidad_ingresada : null,
                'unidad_ingresada' => $r->unidad_ingresada,
                'cantidad_base' => $r->insumo ? round($r->cantidadNetaEquivalente(), 6) : (float)$r->cantidad_usada,
                'rendimiento_porcentaje' => (float)($r->insumo->rendimiento_porcentaje ?? 100),
                'cantidad_bruta_base' => $r->insumo ? round($r->cantidadBrutaDescontar(), 6) : (float)$r->cantidad_usada,
                'stock_disponible' => (float)($r->insumo->stock_actual ?? 0),
                'precio_compra' => (float)($r->insumo->ultimo_precio ?? 0),
            ])->values(),
        ])->values();

        $variantesJson = $variantes->map(fn($v) => [
            'id' => $v->id,
            'nombre' => $v->nombre,
            'stock_armadas' => (float)$v->stock_armadas,
            'insumos_directos' => $v->recetas
                ->filter(fn($r) => $r->tipo_componente === 'insumo' && $r->insumo)
                ->map(fn($r) => [
                    'insumo_id' => $r->insumo_id,
                    'nombre' => $r->insumo->nombre,
                    'unidad' => strtolower($r->insumo->unidad_medida ?? 'unidad'),
                    'cantidad_por_saltena' => (float)$r->cantidad_usada,
                    'rendimiento_porcentaje' => (float)($r->insumo->rendimiento_porcentaje ?? 100),
                    'cantidad_bruta_por_saltena' => round($r->insumo->cantidadBruta((float)$r->cantidad_usada), 4),
                    'stock_disponible' => (float)($r->insumo->stock_actual ?? 0),
                ])->values(),
        ])->values();

        return view('produccion.index', compact(
            'tab',
            'preparaciones',
            'masas',
            'jigotes',
            'variantes',
            'insumos',
            'totalTapasStock',
            'totalJigoteStock',
            'totalSaltenasArmadas',
            'historialTandas',
            'historialArmados',
            'preparacionesJson',
            'variantesJson'
        ));
    }

    /**
     * Paso 1: Registrar Preparación (Masa o Jigote).
     * Descuenta los insumos multiplicados por la proporción elegida (0.5x, 1x, 2x...) y suma al stock disponible.
     */
    public function storeTanda(Request $request)
    {
        SchemaSyncService::ensureUpdatedColumns();

        $fechaHoy = Carbon::now('America/La_Paz')->format('Y-m-d');
        if (!$request->filled('fecha')) {
            $request->merge(['fecha' => $fechaHoy]);
        }
        if ($request->has('tandas')) {
            $request->merge(['tandas' => str_replace(',', '.', (string)$request->tandas)]);
        }
        if ($request->has('cantidad_producida')) {
            $request->merge(['cantidad_producida' => str_replace(',', '.', (string)$request->cantidad_producida)]);
        }

        $request->validate([
            'fecha' => 'required|date',
            'preparacion_id' => 'required|exists:preparaciones,id',
            'tandas' => 'nullable|numeric|min:0.1',
            'cantidad_producida' => 'required|numeric|min:0.5',
            'observaciones' => 'nullable|string|max:500',
        ], [
            'preparacion_id.required' => 'Debes seleccionar qué masa o jigote preparaste.',
            'cantidad_producida.required' => 'Debes indicar la cantidad producida.',
        ]);

        $prep = Preparacion::with('receta.insumo')->findOrFail($request->preparacion_id);
        $numTandas = $request->filled('tandas') && (float)$request->tandas > 0 ? (float)$request->tandas : 1;
        $cantidadProducida = (float)$request->cantidad_producida;

        DB::transaction(function () use ($request, $prep, $numTandas, $cantidadProducida) {
            $costoTotal = 0;

            foreach ($prep->receta as $item) {
                if ($item->insumo) {
                    $cantidadBruta = $item->cantidadBrutaDescontar($request->fecha) * $numTandas;
                    $costoItem = $item->costoLoteItem($request->fecha) * $numTandas;
                    $costoTotal += $costoItem;

                    if ($cantidadBruta > 0) {
                        $item->insumo->decrement('stock_actual', round($cantidadBruta, 6));
                    }
                }
            }

            $prep->increment('stock_actual', $cantidadProducida);

            ProduccionTanda::create([
                'fecha' => $request->fecha,
                'preparacion_id' => $prep->id,
                'tandas' => $numTandas,
                'cantidad_producida' => $cantidadProducida,
                'costo_total' => $costoTotal,
                'observaciones' => $request->observaciones,
            ]);
        });

        $multLabel = $numTandas == 1 ? '1× receta' : rtrim(rtrim(number_format($numTandas, 2), '0'), '.') . '× receta';
        return redirect()->route('produccion.index', ['tab' => 'tandas'])
            ->with('success', "¡Preparación registrada! Se descontaron los insumos ({$multLabel}) y se sumaron +{$cantidadProducida} a '{$prep->nombre}'.");
    }

    /**
     * Anular una preparación equivocada y devolver automáticamente los insumos y el stock.
     */
    public function destroyTanda($id)
    {
        SchemaSyncService::ensureUpdatedColumns();

        $tanda = ProduccionTanda::with('preparacion.receta.insumo')->findOrFail($id);
        $nombrePrep = $tanda->preparacion->nombre ?? 'Preparación';

        DB::transaction(function () use ($tanda) {
            $prep = $tanda->preparacion;
            $numTandas = (float)$tanda->tandas > 0 ? (float)$tanda->tandas : 1;

            if ($prep) {
                foreach ($prep->receta as $item) {
                    if ($item->insumo) {
                        $cantDevolver = $item->cantidadBrutaDescontar($tanda->fecha) * $numTandas;
                        if ($cantDevolver > 0) {
                            $item->insumo->increment('stock_actual', round($cantDevolver, 6));
                        }
                    }
                }

                $nuevoStock = max(0, (float)$prep->stock_actual - (float)$tanda->cantidad_producida);
                $prep->update(['stock_actual' => $nuevoStock]);
            }

            $tanda->delete();
        });

        return redirect()->route('produccion.index', ['tab' => 'historial'])
            ->with('success', "Preparación de '{$nombrePrep}' anulada. Se devolvieron los insumos al almacén y se revirtió el stock.");
    }

    /**
     * Paso 2: Registrar Armado de Salteñas Crudas.
     * Descuenta la Masa elegida (+ merma si hubo), el Jigote elegido (nunca negativo) y los insumos directos marcados.
     */
    public function storeArmado(Request $request)
    {
        SchemaSyncService::ensureUpdatedColumns();

        $fechaHoy = Carbon::now('America/La_Paz')->format('Y-m-d');
        if (!$request->filled('fecha')) {
            $request->merge(['fecha' => $fechaHoy]);
        }

        $request->validate([
            'fecha' => 'required|date',
            'variante_id' => 'required|exists:variantes_saltena,id',
            'cantidad_armada' => 'required|numeric|min:1',
            'tapa_preparacion_id' => 'nullable|exists:preparaciones,id',
            'tapas_usadas' => 'nullable|numeric|min:0',
            'jigote_preparacion_id' => 'nullable|exists:preparaciones,id',
            'jigote_porciones_usadas' => 'nullable|numeric|min:0',
            'insumos_directos' => 'nullable|array',
            'observaciones' => 'nullable|string|max:500',
        ], [
            'variante_id.required' => 'Debes seleccionar qué salteña armaste.',
            'cantidad_armada.required' => 'Debes indicar cuántas salteñas armaste.',
        ]);

        $var = VarianteSaltena::with('recetas.insumo')->findOrFail($request->variante_id);
        $cantidadArmada = (float)$request->cantidad_armada;
        $tapasUsadas = ($request->tapas_usadas !== null && $request->tapas_usadas !== '') ? (float)$request->tapas_usadas : $cantidadArmada;
        $mermaTapas = !empty($request->tapa_preparacion_id) ? max(0, $tapasUsadas - $cantidadArmada) : 0;
        $jigoteSolicitado = ($request->jigote_porciones_usadas !== null && $request->jigote_porciones_usadas !== '') ? (float)$request->jigote_porciones_usadas : $cantidadArmada;
        $terminarOlla = $request->boolean('terminar_olla');

        DB::transaction(function () use ($request, $var, $cantidadArmada, $tapasUsadas, $mermaTapas, $jigoteSolicitado, $terminarOlla) {
            $costoTotalArmado = 0;
            $jigoteDescontadoReal = 0;
            $insumosDescontados = [];

            // 1. Descontar Masa (tapas exactas + merma si hubo)
            if (!empty($request->tapa_preparacion_id) && $tapasUsadas > 0) {
                $prepMasa = Preparacion::find($request->tapa_preparacion_id);
                if ($prepMasa) {
                    $nuevoStockMasa = max(0, (float)$prepMasa->stock_actual - $tapasUsadas);
                    $prepMasa->update(['stock_actual' => $nuevoStockMasa]);
                    $costoTotalArmado += ($tapasUsadas * $prepMasa->costoEnFecha());
                }
            }

            // 2. Descontar Jigote (aproximado: nunca queda en negativo; soporta "Se acabó la olla")
            if (!empty($request->jigote_preparacion_id) && ($jigoteSolicitado > 0 || $terminarOlla)) {
                $prepJigote = Preparacion::find($request->jigote_preparacion_id);
                if ($prepJigote) {
                    $stockPrevio = (float)$prepJigote->stock_actual;
                    if ($terminarOlla || $jigoteSolicitado >= $stockPrevio) {
                        $jigoteDescontadoReal = max(0, $stockPrevio);
                        $prepJigote->update(['stock_actual' => 0]);
                    } else {
                        $jigoteDescontadoReal = $jigoteSolicitado;
                        $prepJigote->decrement('stock_actual', $jigoteSolicitado);
                    }
                    $costoTotalArmado += ($jigoteSolicitado * $prepJigote->costoEnFecha());
                }
            }

            // 3. Descontar Insumos Directos opcionales marcados en el modal (ej. huevo, aceituna, pasa)
            $idsMarcados = array_map('intval', (array)$request->input('insumos_directos', []));
            if (!empty($idsMarcados)) {
                foreach ($var->recetas as $receta) {
                    if ($receta->tipo_componente === 'insumo' && $receta->insumo && in_array((int)$receta->insumo_id, $idsMarcados, true)) {
                        $cantNeta = (float)$receta->cantidad_usada * $cantidadArmada;
                        $cantBruta = $receta->insumo->cantidadBruta($cantNeta);
                        if ($cantBruta > 0) {
                            $receta->insumo->decrement('stock_actual', $cantBruta);
                            $costoTotalArmado += ($cantBruta * (float)$receta->insumo->ultimo_precio);
                            $insumosDescontados[] = [
                                'insumo_id' => $receta->insumo_id,
                                'nombre' => $receta->insumo->nombre,
                                'unidad' => strtolower($receta->insumo->unidad_medida ?? 'unidad'),
                                'cantidad' => round($cantBruta, 4),
                            ];
                        }
                    }
                }
            }

            // 4. Sumar Salteñas Crudas (Armadas)
            $var->increment('stock_armadas', $cantidadArmada);

            // 5. Registrar evento de armado
            ProduccionArmado::create([
                'fecha' => $request->fecha,
                'variante_id' => $var->id,
                'cantidad_armada' => $cantidadArmada,
                'tapa_preparacion_id' => $request->tapa_preparacion_id ?: null,
                'tapas_usadas' => !empty($request->tapa_preparacion_id) ? $tapasUsadas : 0,
                'merma_tapas' => $mermaTapas,
                'jigote_preparacion_id' => $request->jigote_preparacion_id ?: null,
                'jigote_porciones_usadas' => !empty($request->jigote_preparacion_id) ? $jigoteDescontadoReal : 0,
                'costo_total_armado' => $costoTotalArmado,
                'insumos_descontados_json' => !empty($insumosDescontados) ? $insumosDescontados : null,
                'observaciones' => $request->observaciones,
            ]);
        });

        return redirect()->route('produccion.index', ['tab' => 'armado'])
            ->with('success', "¡Armado registrado! +{$cantidadArmada} Salteñas Crudas de '{$var->nombre}' agregadas al stock.");
    }

    /**
     * Anular un armado equivocado y devolver masa, jigote, insumos directos y revertir salteñas armadas.
     */
    public function destroyArmado($id)
    {
        SchemaSyncService::ensureUpdatedColumns();

        $armado = ProduccionArmado::with(['variante', 'tapaPreparacion', 'jigotePreparacion'])->findOrFail($id);
        $nombreVar = $armado->variante->nombre ?? 'Salteña';

        DB::transaction(function () use ($armado) {
            if ($armado->tapaPreparacion && (float)$armado->tapas_usadas > 0) {
                $armado->tapaPreparacion->increment('stock_actual', (float)$armado->tapas_usadas);
            }

            if ($armado->jigotePreparacion && (float)$armado->jigote_porciones_usadas > 0) {
                $armado->jigotePreparacion->increment('stock_actual', (float)$armado->jigote_porciones_usadas);
            }

            if (!empty($armado->insumos_descontados_json) && is_array($armado->insumos_descontados_json)) {
                foreach ($armado->insumos_descontados_json as $item) {
                    if (!empty($item['insumo_id']) && !empty($item['cantidad'])) {
                        $ins = Insumo::find($item['insumo_id']);
                        if ($ins) {
                            $ins->increment('stock_actual', (float)$item['cantidad']);
                        }
                    }
                }
            }

            if ($armado->variante) {
                $nuevoStockArmadas = max(0, (float)$armado->variante->stock_armadas - (float)$armado->cantidad_armada);
                $armado->variante->update(['stock_armadas' => $nuevoStockArmadas]);
            }

            $armado->delete();
        });

        return redirect()->route('produccion.index', ['tab' => 'historial'])
            ->with('success', "Armado de '{$nombreVar}' anulado. Se restauraron masa, jigote e insumos.");
    }

    /**
     * Ajuste manual de stock de preparación (o poner en 0 cuando se terminó la olla)
     */
    public function ajustarStock(Request $request, $id)
    {
        SchemaSyncService::ensureUpdatedColumns();

        $request->validate([
            'nuevo_stock' => 'required|numeric|min:0',
        ]);

        $prep = Preparacion::findOrFail($id);
        $anterior = (float)$prep->stock_actual;
        $nuevo = (float)$request->nuevo_stock;
        $prep->stock_actual = $nuevo;
        $prep->save();

        return redirect()->back()->with('success', "Stock de '{$prep->nombre}' ajustado de {$anterior} a {$nuevo}.");
    }
}
