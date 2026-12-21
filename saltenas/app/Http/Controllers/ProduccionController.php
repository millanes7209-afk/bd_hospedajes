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

        $variantes = VarianteSaltena::with(['recetas.insumo.preciosHistorial', 'recetas.preparacion'])
            ->where('activo', true)
            ->orderByRaw('CASE WHEN stock_armadas > 0 THEN 0 ELSE 1 END')
            ->orderBy('nombre')
            ->get();

        $insumos = Insumo::orderByRaw('CASE WHEN stock_actual > 0 THEN 0 ELSE 1 END')->orderBy('nombre')->get();

        // Métricas de Stock Actual en Cocina
        $totalTapasStock = $masas->sum('stock_tapas_45') + $masas->sum('stock_tapas_38');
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
            'stock_tapas_45' => (float)$p->stock_tapas_45,
            'stock_tapas_38' => (float)$p->stock_tapas_38,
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

        $variantesJson = $variantes->map(function ($v) {
            $recetaMasa = $v->recetas->first(fn($r) => $r->tipo_componente === 'preparacion' && $r->preparacion && strtolower($r->preparacion->tipo_preparacion ?? 'masa') === 'masa');
            return [
                'id' => $v->id,
                'nombre' => $v->nombre,
                'stock_armadas' => (float)$v->stock_armadas,
                'tapa_preparacion_id' => $recetaMasa?->preparacion_id,
                'gramos_tapa' => $recetaMasa ? (float)($recetaMasa->gramos_por_tapa ?: 45) : null,
                'tapa_nombre' => $recetaMasa?->preparacion?->nombre,
                'stock_tapas_disponible' => $recetaMasa
                    ? (float)($recetaMasa->gramos_por_tapa == 38 ? $recetaMasa->preparacion->stock_tapas_38 : $recetaMasa->preparacion->stock_tapas_45)
                    : 0,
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
            ];
        })->values();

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
        if (!$request->filled('fecha')) $request->merge(['fecha' => $fechaHoy]);
        foreach (['tandas', 'cantidad_producida', 'tapas_45', 'tapas_38'] as $field) {
            if ($request->has($field)) $request->merge([$field => str_replace(',', '.', (string)$request->input($field))]);
        }

        $request->validate([
            'fecha' => 'required|date',
            'preparacion_id' => 'required|exists:preparaciones,id',
            'tandas' => 'nullable|numeric|min:0.1',
            'cantidad_producida' => 'nullable|numeric|min:0.5',
            'tapas_45' => 'nullable|integer|min:0',
            'tapas_38' => 'nullable|integer|min:0',
            'observaciones' => 'nullable|string|max:500',
        ]);

        $prep = Preparacion::with('receta.insumo')->findOrFail($request->preparacion_id);
        $esMasa = strtolower($prep->tipo_preparacion ?? 'masa') === 'masa';
        $numTandas = $request->filled('tandas') && (float)$request->tandas > 0 ? (float)$request->tandas : 1;
        $cantidad45 = $esMasa ? (int)$request->input('tapas_45', 0) : 0;
        $cantidad38 = $esMasa ? (int)$request->input('tapas_38', 0) : 0;
        $cantidadProducida = $esMasa ? ($cantidad45 + $cantidad38) : (float)$request->cantidad_producida;
        if ($cantidadProducida <= 0) {
            return redirect()->route('produccion.index', ['tab' => 'tandas'])
                ->with('error', $esMasa ? 'Indica cu?ntas tapas de 45 g y/o 38 g salieron.' : 'Debes indicar la cantidad de jigote producido.');
        }

        DB::transaction(function () use ($request, $prep, $numTandas, $cantidadProducida, $cantidad45, $cantidad38, $esMasa) {
            $costoTotal = 0;
            foreach ($prep->receta as $item) {
                if (!$item->insumo) continue;
                $cantidadBruta = $item->cantidadBrutaDescontar($request->fecha) * $numTandas;
                $costoTotal += $item->costoLoteItem($request->fecha) * $numTandas;
                if ($cantidadBruta > 0) $item->insumo->decrement('stock_actual', round($cantidadBruta, 6));
            }

            if ($esMasa) {
                if ($cantidad45 > 0) $prep->increment('stock_tapas_45', $cantidad45);
                if ($cantidad38 > 0) $prep->increment('stock_tapas_38', $cantidad38);
            } else {
                $prep->increment('stock_actual', $cantidadProducida);
            }

            ProduccionTanda::create([
                'fecha' => $request->fecha,
                'preparacion_id' => $prep->id,
                'tandas' => $numTandas,
                'cantidad_producida' => $cantidadProducida,
                'cantidad_tapas_45' => $cantidad45,
                'cantidad_tapas_38' => $cantidad38,
                'costo_total' => $costoTotal,
                'observaciones' => $request->observaciones,
            ]);
        });

        $resumen = $esMasa
            ? trim(($cantidad45 ? "{$cantidad45} tapas de 45 g" : '') . ($cantidad45 && $cantidad38 ? ' y ' : '') . ($cantidad38 ? "{$cantidad38} tapas de 38 g" : ''))
            : "{$cantidadProducida} porciones";
        return redirect()->route('produccion.index', ['tab' => 'tandas'])
            ->with('success', "Preparaci?n registrada: {$resumen} de '{$prep->nombre}'. Se descontaron los ingredientes de una sola tanda.");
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

                if (strtolower($prep->tipo_preparacion ?? 'masa') === 'masa') {
                    $prep->refresh();
                    $restar45 = (float)($tanda->cantidad_tapas_45 ?? 0);
                    $restar38 = (float)($tanda->cantidad_tapas_38 ?? 0);
                    if ((float)$prep->stock_tapas_45 < $restar45 || (float)$prep->stock_tapas_38 < $restar38) {
                        throw \Illuminate\Validation\ValidationException::withMessages(['tanda' => 'No se puede anular esta tanda porque parte de sus tapas ya se us? o el stock fue ajustado.']);
                    }
                    $prep->decrement('stock_tapas_45', $restar45);
                    $prep->decrement('stock_tapas_38', $restar38);
                } else {
                    $nuevoStock = max(0, (float)$prep->stock_actual - (float)$tanda->cantidad_producida);
                    $prep->update(['stock_actual' => $nuevoStock]);
                }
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
        if (!$request->filled('fecha')) $request->merge(['fecha' => $fechaHoy]);

        $request->validate([
            'fecha' => 'required|date', 'variante_id' => 'required|exists:variantes_saltena,id',
            'cantidad_armada' => 'required|numeric|min:1', 'tapas_usadas' => 'nullable|numeric|min:0',
            'jigote_preparacion_id' => 'nullable|exists:preparaciones,id',
            'jigote_porciones_usadas' => 'nullable|numeric|min:0', 'insumos_directos' => 'nullable|array',
            'observaciones' => 'nullable|string|max:500',
        ]);

        $var = VarianteSaltena::with('recetas.insumo', 'recetas.preparacion')->findOrFail($request->variante_id);
        $recetaMasa = $var->recetas->first(fn($r) => $r->tipo_componente === 'preparacion' && $r->preparacion && strtolower($r->preparacion->tipo_preparacion ?? '') === 'masa');
        $prepMasa = $recetaMasa?->preparacion;
        $gramosTapa = $recetaMasa ? (float)($recetaMasa->gramos_por_tapa ?: 45) : null;
        $cantidadArmada = (float)$request->cantidad_armada;
        $tapasUsadas = $prepMasa ? (($request->tapas_usadas !== null && $request->tapas_usadas !== '') ? (float)$request->tapas_usadas : $cantidadArmada) : 0;
        $mermaTapas = max(0, $tapasUsadas - $cantidadArmada);
        $jigoteSolicitado = ($request->jigote_porciones_usadas !== null && $request->jigote_porciones_usadas !== '') ? (float)$request->jigote_porciones_usadas : $cantidadArmada;
        $terminarOlla = $request->boolean('terminar_olla');
        $jigoteReceta = $var->recetas->first(fn($r) => $r->tipo_componente === 'preparacion' && $r->preparacion && strtolower($r->preparacion->tipo_preparacion ?? '') === 'jigote');
        $idJigote = $request->jigote_preparacion_id ?: ($jigoteReceta?->preparacion_id);

        DB::transaction(function () use ($request, $var, $prepMasa, $gramosTapa, $cantidadArmada, $tapasUsadas, $mermaTapas, $jigoteSolicitado, $terminarOlla, $idJigote) {
            $costoTotalArmado = 0; $jigoteDescontadoReal = 0; $insumosDescontados = [];
            if ($prepMasa && $tapasUsadas > 0) {
                $colStock = $gramosTapa == 38 ? 'stock_tapas_38' : 'stock_tapas_45';
                $prepMasa = Preparacion::whereKey($prepMasa->id)->lockForUpdate()->firstOrFail();
                $disponible = (float)$prepMasa->{$colStock};
                if ($tapasUsadas > $disponible) throw \Illuminate\Validation\ValidationException::withMessages(['tapas_usadas' => "No hay suficientes tapas de {$gramosTapa} g. Disponibles: {$disponible}."]);
                $prepMasa->decrement($colStock, $tapasUsadas);
                $costoTotalArmado += $tapasUsadas * $prepMasa->costoEnFecha() * ($gramosTapa / 45);
            }
            if ($idJigote && ($jigoteSolicitado > 0 || $terminarOlla)) {
                $prepJigote = Preparacion::find($idJigote);
                if ($prepJigote) {
                    $stockPrevio = (float)$prepJigote->stock_actual;
                    if ($terminarOlla || $jigoteSolicitado >= $stockPrevio) { $jigoteDescontadoReal = max(0, $stockPrevio); $prepJigote->update(['stock_actual' => 0]); }
                    else { $jigoteDescontadoReal = $jigoteSolicitado; $prepJigote->decrement('stock_actual', $jigoteSolicitado); }
                    $costoTotalArmado += $jigoteSolicitado * $prepJigote->costoEnFecha();
                }
            }
            $idsMarcados = array_map('intval', (array)$request->input('insumos_directos', []));
            foreach ($var->recetas as $receta) {
                if ($receta->tipo_componente === 'insumo' && $receta->insumo && in_array((int)$receta->insumo_id, $idsMarcados, true)) {
                    $cantBruta = $receta->insumo->cantidadBruta((float)$receta->cantidad_usada * $cantidadArmada);
                    if ($cantBruta > 0) {
                        $receta->insumo->decrement('stock_actual', $cantBruta); $costoTotalArmado += $cantBruta * (float)$receta->insumo->ultimo_precio;
                        $insumosDescontados[] = ['insumo_id'=>$receta->insumo_id,'nombre'=>$receta->insumo->nombre,'unidad'=>strtolower($receta->insumo->unidad_medida ?? 'unidad'),'cantidad'=>round($cantBruta,4)];
                    }
                }
            }
            $var->increment('stock_armadas', $cantidadArmada);
            ProduccionArmado::create([
                'fecha'=>$request->fecha,'variante_id'=>$var->id,'cantidad_armada'=>$cantidadArmada,
                'tapa_preparacion_id'=>$prepMasa?->id,'tapas_usadas'=>$tapasUsadas,'gramos_tapa'=>$gramosTapa,'merma_tapas'=>$mermaTapas,
                'jigote_preparacion_id'=>$idJigote,'jigote_porciones_usadas'=>$jigoteDescontadoReal,
                'costo_total_armado'=>$costoTotalArmado,'insumos_descontados_json'=>$insumosDescontados ?: null,'observaciones'=>$request->observaciones,
            ]);
        });
        return redirect()->route('produccion.index', ['tab'=>'armado'])->with('success', "Armado registrado: +{$cantidadArmada} salte?as crudas de '{$var->nombre}'.");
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
                $colStock = (float)($armado->gramos_tapa ?: 45) == 38 ? 'stock_tapas_38' : 'stock_tapas_45';
                $armado->tapaPreparacion->increment($colStock, (float)$armado->tapas_usadas);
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
        $prep = Preparacion::findOrFail($id);
        if (strtolower($prep->tipo_preparacion ?? 'masa') === 'masa') {
            $request->validate(['nuevo_stock_45'=>'required|numeric|min:0','nuevo_stock_38'=>'required|numeric|min:0']);
            $prep->update(['stock_tapas_45'=>$request->nuevo_stock_45,'stock_tapas_38'=>$request->nuevo_stock_38]);
            return redirect()->back()->with('success', "Stock de tapas de '{$prep->nombre}' actualizado.");
        }
        $request->validate(['nuevo_stock'=>'required|numeric|min:0']);
        $anterior=(float)$prep->stock_actual; $nuevo=(float)$request->nuevo_stock;
        $prep->update(['stock_actual'=>$nuevo]);
        return redirect()->back()->with('success', "Stock de '{$prep->nombre}' ajustado de {$anterior} a {$nuevo}.");
    }
}
