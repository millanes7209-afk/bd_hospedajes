<?php

namespace App\Http\Controllers;

use App\Models\Insumo;
use App\Models\Horneado;
use App\Models\Preparacion;
use App\Models\ProduccionArmado;
use App\Models\ProduccionTanda;
use App\Models\ProduccionTandaTapa;
use App\Models\PreparacionTapaStock;
use App\Models\TapaGramaje;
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
        if (!in_array($tab, ['tandas', 'armado', 'hornear', 'historial'])) {
            $tab = 'tandas';
        }

        // Preparaciones separadas estrictamente por tipo (stock disponible primero)
        $preparaciones = Preparacion::with(['receta.insumo.preciosHistorial', 'tapasStock.gramaje'])
            ->orderByRaw('CASE WHEN stock > 0 THEN 0 ELSE 1 END')
            ->orderBy('nombre')
            ->get();

        $masas = $preparaciones->filter(fn($p) => strtolower($p->tipo ?? 'masa') === 'masa')->values();
        $jigotes = $preparaciones->filter(fn($p) => strtolower($p->tipo ?? 'masa') === 'jigote')->values();

        $variantes = VarianteSaltena::with(['recetas.insumo.preciosHistorial', 'recetas.preparacion'])
            ->where('activo', true)
            ->orderByRaw('CASE WHEN stock_armadas > 0 THEN 0 ELSE 1 END')
            ->orderBy('nombre')
            ->get();

        $insumos = Insumo::orderByRaw('CASE WHEN stock_actual > 0 THEN 0 ELSE 1 END')->orderBy('nombre')->get();

        // Métricas de Stock Actual en Cocina
        $totalTapasStock = $masas->sum(fn($p) => $p->tapasStock->sum('stock'));
        $gramajesTapa = TapaGramaje::where('activo', true)->orderBy('gramos')->get();
        $totalJigoteStock = $jigotes->sum('stock');
        $totalSaltenasArmadas = $variantes->sum('stock_armadas');
        $totalSaltenasListas = $variantes->sum('stock_listas');

        // Historiales recientes
        $historialTandas = ProduccionTanda::with(['preparacion', 'tapas.gramaje'])->orderByDesc('fecha')->orderByDesc('id')->take(30)->get();
        $historialArmados = ProduccionArmado::with(['variante', 'tapaPreparacion', 'jigotePreparacion'])->orderByDesc('fecha')->orderByDesc('id')->take(30)->get();
        $historialHorneados = Horneado::with('variante')->orderByDesc('fecha')->orderByDesc('id')->take(30)->get();

        // Datos JSON para modales reactivos (Alpine.js)
        $preparacionesJson = $preparaciones->map(fn($p) => [
            'id' => $p->id,
            'nombre' => $p->nombre,
            'tipo' => strtolower($p->tipo ?? 'masa'),
            'rinde_cantidad' => (float)$p->rinde_cantidad,
            'stock' => (float)$p->stock,
            'stock_por_gramaje' => $p->tapasStock->mapWithKeys(fn($st) => [(string)(float)$st->gramaje->gramos => (float)$st->stock]),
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
            $recetaMasa = $v->recetas->first(fn($r) => $r->tipo_componente === 'preparacion' && $r->preparacion && strtolower($r->preparacion->tipo ?? 'masa') === 'masa');
            $recetaJigote = $v->recetas->first(fn($r) => $r->tipo_componente === 'preparacion' && $r->preparacion && strtolower($r->preparacion->tipo ?? '') === 'jigote');
            return [
                'id' => $v->id,
                'nombre' => $v->nombre,
                'stock_armadas' => (float)$v->stock_armadas,
                'stock_listas' => (float)$v->stock_listas,
                'tapa_preparacion_id' => $recetaMasa?->preparacion_id,
                'gramos_tapa' => $recetaMasa ? (float)($recetaMasa->gramos_por_tapa ?: 45) : null,
                'tapa_nombre' => $recetaMasa?->preparacion?->nombre,
                'tapas_por_saltena' => (float)($recetaMasa?->cantidad_usada ?: 1),
                'jigote_preparacion_id' => $recetaJigote?->preparacion_id,
                'jigote_nombre' => $recetaJigote?->preparacion?->nombre,
                'jigote_por_saltena' => (float)($recetaJigote?->cantidad_usada ?: 1),
                'jigote_stock_disponible' => (float)($recetaJigote?->preparacion?->stock ?? 0),
                'stock_tapas_disponible' => $recetaMasa
                    ? (float)($recetaMasa->preparacion->tapasStock->first(fn($st) => (float)$st->gramaje->gramos === (float)($recetaMasa->gramos_por_tapa ?: 45))?->stock ?? 0)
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
            'totalSaltenasListas',
            'historialHorneados',
            'historialTandas',
            'historialArmados',
            'preparacionesJson',
            'variantesJson',
            'gramajesTapa'
        ));
    }

    /**
     * Paso 1: Registrar Preparación (Masa o Jigote).
     * Descuenta los insumos multiplicados por la proporción elegida (0.5x, 1x, 2x...) y suma al stock disponible.
     */
    public function storeTanda(Request $request)
    {
        SchemaSyncService::ensureUpdatedColumns();
        if (!$request->filled('fecha')) $request->merge(['fecha'=>Carbon::now('America/La_Paz')->format('Y-m-d')]);
        if ($request->has('tandas')) $request->merge(['tandas'=>str_replace(',', '.', (string)$request->input('tandas'))]);
        if ($request->has('cantidad_producida')) $request->merge(['cantidad_producida'=>str_replace(',', '.', (string)$request->input('cantidad_producida'))]);
        $request->validate([
            'fecha'=>'required|date','preparacion_id'=>'required|exists:preparaciones,id','tandas'=>'nullable|numeric|min:0.1',
            'cantidad_producida'=>'nullable|numeric|min:0.5','tapas'=>'nullable|array','tapas.*'=>'nullable|integer|min:0','observaciones'=>'nullable|string|max:500',
        ]);
        $prep=Preparacion::with('receta.insumo')->findOrFail($request->preparacion_id);
        $esMasa=strtolower($prep->tipo ?? 'masa')==='masa';
        $numTandas=$request->filled('tandas') && (float)$request->tandas>0 ? (float)$request->tandas : 1;
        $salidas=[]; $cantidadProducida=0;
        if ($esMasa) foreach (TapaGramaje::where('activo',true)->get() as $g) { $qty=(int)$request->input("tapas.{$g->id}",0); if($qty>0){$salidas[]=['gramaje'=>$g,'cantidad'=>$qty];$cantidadProducida+=$qty;} }
        else $cantidadProducida=(float)$request->cantidad_producida;
        if($cantidadProducida<=0) return redirect()->route('produccion.index',['tab'=>'tandas'])->with('error',$esMasa?'Indica cuantas tapas salieron en al menos un gramaje.':'Debes indicar la cantidad de jigote producido.');
        DB::transaction(function() use($request,$prep,$numTandas,$cantidadProducida,$esMasa,$salidas){
            $costoTotal=0;
            $requeridos = [];
            foreach($prep->receta as $item){
                if(!$item->insumo) continue;
                $bruta = $item->cantidadBrutaDescontar($request->fecha) * $numTandas;
                $costoTotal += $item->costoLoteItem($request->fecha) * $numTandas;
                if ($bruta > 0) {
                    $id = (int)$item->insumo_id;
                    $requeridos[$id] = ($requeridos[$id] ?? 0) + $bruta;
                }
            }
            $insumosBloqueados = Insumo::whereIn('id', array_keys($requeridos))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($requeridos as $insumoId => $cantidad) {
                $insumo = $insumosBloqueados->get($insumoId);
                $disponible = (float)($insumo?->stock_actual ?? 0);
                if (!$insumo || $cantidad > $disponible + 0.000001) {
                    $nombre = $insumo?->nombre ?? 'insumo';
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'insumos' => "No alcanza {$nombre}: necesitas {$cantidad} y hay {$disponible}. No se registró la preparación.",
                    ]);
                }
            }
            foreach ($requeridos as $insumoId => $cantidad) {
                $insumosBloqueados->get($insumoId)->decrement('stock_actual', round($cantidad, 6));
            }
            if(!$esMasa) $prep->increment('stock',$cantidadProducida);
            $tanda=ProduccionTanda::create(['fecha'=>$request->fecha,'preparacion_id'=>$prep->id,'tandas'=>$numTandas,'cantidad_producida'=>$cantidadProducida,'cantidad_tapas_45'=>0,'cantidad_tapas_38'=>0,'costo_total'=>$costoTotal,'observaciones'=>$request->observaciones]);
            foreach($salidas as $salida){
                $stock=PreparacionTapaStock::firstOrCreate(['preparacion_id'=>$prep->id,'gramaje_id'=>$salida['gramaje']->id],['stock'=>0]);
                $stock->increment('stock',$salida['cantidad']);
                ProduccionTandaTapa::create(['produccion_tanda_id'=>$tanda->id,'gramaje_id'=>$salida['gramaje']->id,'cantidad'=>$salida['cantidad']]);
            }
        });
        $resumen=$esMasa ? implode(', ',array_map(fn($x)=>$x['cantidad'].' tapas de '.(float)$x['gramaje']->gramos.' g',$salidas)) : "{$cantidadProducida} porciones";
        return redirect()->route('produccion.index',['tab'=>'tandas'])->with('success',"Preparacion registrada: {$resumen} de '{$prep->nombre}'.");
    }

    /**
     * Anular una preparación equivocada y devolver automáticamente los insumos y el stock.
     */
    public function destroyTanda($id)
    {
        SchemaSyncService::ensureUpdatedColumns();

        $tanda = ProduccionTanda::with(['preparacion.receta.insumo','tapas'])->findOrFail($id);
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

                if (strtolower($prep->tipo ?? 'masa') === 'masa') {
                    foreach ($tanda->tapas as $producido) {
                        $stock=PreparacionTapaStock::where('preparacion_id',$prep->id)->where('gramaje_id',$producido->gramaje_id)->lockForUpdate()->first();
                        if (!$stock || (float)$stock->stock < (float)$producido->cantidad) throw \Illuminate\Validation\ValidationException::withMessages(['tanda'=>'No se puede anular: parte de esas tapas ya se us? o se ajust? el stock.']);
                        $stock->decrement('stock',(float)$producido->cantidad);
                    }
                } else {
                    $nuevoStock = max(0, (float)$prep->stock - (float)$tanda->cantidad_producida);
                    $prep->update(['stock' => $nuevoStock]);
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
            'jigote_porciones_usadas' => 'nullable|numeric|min:0', 'insumos_directos' => 'nullable|array',
            'observaciones' => 'nullable|string|max:500',
        ]);

        $var = VarianteSaltena::with('recetas.insumo', 'recetas.preparacion')->findOrFail($request->variante_id);
        $recetaMasa = $var->recetas->first(fn($r) => $r->tipo_componente === 'preparacion' && $r->preparacion && strtolower($r->preparacion->tipo ?? '') === 'masa');
        $prepMasa = $recetaMasa?->preparacion;
        if (!$prepMasa) {
            throw \Illuminate\Validation\ValidationException::withMessages(['variante_id' => "La receta de {$var->nombre} no tiene una masa vinculada. No se registró el armado."]);
        }
        $gramosTapa = $recetaMasa ? (float)($recetaMasa->gramos_por_tapa ?: 45) : null;
        $tapasPorSaltena = (float)($recetaMasa?->cantidad_usada ?: 1);
        $cantidadArmada = (float)$request->cantidad_armada;
        $tapasEsperadas = $cantidadArmada * $tapasPorSaltena;
        $tapasUsadas = $prepMasa ? (($request->tapas_usadas !== null && $request->tapas_usadas !== '') ? (float)$request->tapas_usadas : $tapasEsperadas) : 0;
        if ($prepMasa && $tapasUsadas <= 0) {
            throw \Illuminate\Validation\ValidationException::withMessages(['tapas_usadas' => 'Indica cuántas tapas se usarán para este armado.']);
        }
        $mermaTapas = max(0, $tapasUsadas - $tapasEsperadas);
        $recetaJigote = $var->recetas->first(fn($r) => $r->tipo_componente === 'preparacion' && $r->preparacion && strtolower($r->preparacion->tipo ?? '') === 'jigote');
        $prepJigote = $recetaJigote?->preparacion;
        if (!$prepJigote) {
            throw \Illuminate\Validation\ValidationException::withMessages(['variante_id' => "La receta de {$var->nombre} no tiene un jigote vinculado. No se registró el armado."]);
        }
        $porcionesPorSaltena = (float)($recetaJigote?->cantidad_usada ?: 1);
        $jigoteSolicitado = ($request->jigote_porciones_usadas !== null && $request->jigote_porciones_usadas !== '') ? (float)$request->jigote_porciones_usadas : ($cantidadArmada * $porcionesPorSaltena);
        $terminarOlla = $request->boolean('terminar_olla');
        if ($prepJigote && !$terminarOlla && $jigoteSolicitado <= 0) {
            throw \Illuminate\Validation\ValidationException::withMessages(['jigote_porciones_usadas' => 'Indica cuántas porciones de jigote se usarán.']);
        }
        $idJigote = $prepJigote?->id;

        DB::transaction(function () use ($request, $var, $prepMasa, $gramosTapa, $cantidadArmada, $tapasUsadas, $mermaTapas, $jigoteSolicitado, $terminarOlla, $idJigote) {
            $costoTotalArmado = 0; $jigoteDescontadoReal = 0; $insumosDescontados = [];
            if ($prepMasa && $tapasUsadas > 0) {
                $gramaje = TapaGramaje::where('gramos',$gramosTapa)->where('activo',true)->firstOrFail();
                $stockMasa = PreparacionTapaStock::where('preparacion_id',$prepMasa->id)->where('gramaje_id',$gramaje->id)->lockForUpdate()->first();
                $disponible = (float)($stockMasa->stock ?? 0);
                if ($tapasUsadas > $disponible) throw \Illuminate\Validation\ValidationException::withMessages(['tapas_usadas' => "No hay suficientes tapas de {$gramosTapa} g. Disponibles: {$disponible}."]);
                $stockMasa->decrement('stock', $tapasUsadas);
                $costoTotalArmado += $tapasUsadas * $prepMasa->costoEnFecha() * ($gramosTapa / 45);
            }
            if ($idJigote && ($jigoteSolicitado > 0 || $terminarOlla)) {
                $prepJigote = Preparacion::whereKey($idJigote)->lockForUpdate()->firstOrFail();
                $stockPrevio = (float)$prepJigote->stock;
                if ($terminarOlla) {
                    $jigoteDescontadoReal = $stockPrevio;
                    $prepJigote->update(['stock'=>0]);
                } else {
                    if ($jigoteSolicitado > $stockPrevio) throw \Illuminate\Validation\ValidationException::withMessages(['jigote_porciones_usadas'=>"No hay suficientes porciones de {$prepJigote->nombre}. Disponibles: {$stockPrevio}."]);
                    $jigoteDescontadoReal = $jigoteSolicitado;
                    $prepJigote->decrement('stock',$jigoteDescontadoReal);
                }
                $costoTotalArmado += $jigoteDescontadoReal * $prepJigote->costoEnFecha();
            }
            $idsMarcados = array_map('intval', (array)$request->input('insumos_directos', []));
            $directosRequeridos = [];
            foreach ($var->recetas as $receta) {
                if ($receta->tipo_componente === 'insumo' && $receta->insumo && in_array((int)$receta->insumo_id, $idsMarcados, true)) {
                    $cantBruta = $receta->insumo->cantidadBruta((float)$receta->cantidad_usada * $cantidadArmada);
                    if ($cantBruta > 0) {
                        $insumoId = (int)$receta->insumo_id;
                        $directosRequeridos[$insumoId] = ($directosRequeridos[$insumoId] ?? 0) + $cantBruta;
                    }
                }
            }
            $directosBloqueados = Insumo::whereIn('id', array_keys($directosRequeridos))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($directosRequeridos as $insumoId => $cantidad) {
                $insumo = $directosBloqueados->get($insumoId);
                $disponible = (float)($insumo?->stock_actual ?? 0);
                if (!$insumo || $cantidad > $disponible + 0.000001) {
                    $nombre = $insumo?->nombre ?? 'insumo';
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'insumos_directos' => "No alcanza {$nombre}: necesitas {$cantidad} y hay {$disponible}. No se registró el armado.",
                    ]);
                }
            }
            foreach ($var->recetas as $receta) {
                if ($receta->tipo_componente === 'insumo' && $receta->insumo && in_array((int)$receta->insumo_id, $idsMarcados, true)) {
                    $cantBruta = $receta->insumo->cantidadBruta((float)$receta->cantidad_usada * $cantidadArmada);
                    if ($cantBruta > 0) {
                        $directosBloqueados->get((int)$receta->insumo_id)->decrement('stock_actual', $cantBruta);
                        $costoTotalArmado += $cantBruta * (float)$receta->insumo->ultimo_precio;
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

    /** Registrar horneado: buenas pasan a listas, malas se pierden y devueltas quedan crudas. */
    public function storeHorneado(Request $request)
    {
        SchemaSyncService::ensureUpdatedColumns();
        $request->validate([
            'fecha' => 'required|date', 'variante_id' => 'required|exists:variantes_saltena,id',
            'cantidad_entrada' => 'required|integer|min:1', 'cantidad_buenas' => 'required|integer|min:0',
            'cantidad_malas' => 'required|integer|min:0', 'observaciones' => 'nullable|string|max:500',
        ]);
        $entrada=(int)$request->cantidad_entrada; $buenas=(int)$request->cantidad_buenas; $malas=(int)$request->cantidad_malas;
        if ($buenas + $malas > $entrada) throw \Illuminate\Validation\ValidationException::withMessages(['cantidad_buenas'=>'Buenas y malas no pueden superar la cantidad que entro al horno.']);
        $regresadas=$entrada-$buenas-$malas;
        DB::transaction(function () use ($request,$entrada,$buenas,$malas,$regresadas) {
            $var=VarianteSaltena::whereKey($request->variante_id)->lockForUpdate()->firstOrFail();
            if ((int)$var->stock_armadas < $entrada) throw \Illuminate\Validation\ValidationException::withMessages(['cantidad_entrada'=>"Solo hay {$var->stock_armadas} saltenas crudas disponibles."]);
            $var->decrement('stock_armadas',$buenas+$malas);
            $var->increment('stock_listas',$buenas);
            Horneado::create(['fecha'=>$request->fecha,'variante_id'=>$var->id,'cantidad_entrada'=>$entrada,'cantidad_buenas'=>$buenas,'cantidad_malas'=>$malas,'cantidad_regresadas_crudas'=>$regresadas,'observaciones'=>$request->observaciones]);
        });
        return redirect()->route('produccion.index',['tab'=>'hornear'])->with('success',"Horneado registrado: {$buenas} buenas listas, {$malas} malas y {$regresadas} devueltas crudas.");
    }

    /** Anular hornada solo si las unidades buenas siguen disponibles. */
    public function destroyHorneado($id)
    {
        SchemaSyncService::ensureUpdatedColumns();
        $horneado=Horneado::with('variante')->findOrFail($id);
        DB::transaction(function () use ($horneado) {
            $var=VarianteSaltena::whereKey($horneado->variante_id)->lockForUpdate()->firstOrFail();
            if ((int)$var->stock_listas < (int)$horneado->cantidad_buenas) throw \Illuminate\Validation\ValidationException::withMessages(['horneado'=>'No se puede anular: parte de las saltenas buenas ya salieron en un despacho.']);
            $var->decrement('stock_listas',(int)$horneado->cantidad_buenas);
            $var->increment('stock_armadas',(int)$horneado->cantidad_entrada);
            $horneado->delete();
        });
        return redirect()->route('produccion.index',['tab'=>'hornear'])->with('success','Horneado anulado; todas las unidades volvieron a crudas.');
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
                $gramaje = TapaGramaje::where('gramos',(float)($armado->gramos_tapa ?: 45))->first();
                if ($gramaje) {
                    $stock = PreparacionTapaStock::firstOrCreate(['preparacion_id'=>$armado->tapaPreparacion->id,'gramaje_id'=>$gramaje->id],['stock'=>0]);
                    $stock->increment('stock',(float)$armado->tapas_usadas);
                }
            }

            if ($armado->jigotePreparacion && (float)$armado->jigote_porciones_usadas > 0) {
                $armado->jigotePreparacion->increment('stock', (float)$armado->jigote_porciones_usadas);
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
        if (strtolower($prep->tipo ?? 'masa') === 'masa') {
            $request->validate(['stock'=>'required|array']);
            foreach (TapaGramaje::where('activo',true)->get() as $gramaje) {
                $qty=$request->input('stock.'.$gramaje->id);
                if ($qty===null || !is_numeric($qty) || (float)$qty<0) throw \Illuminate\Validation\ValidationException::withMessages(['stock'=>'Indica un stock valido para cada gramaje.']);
                PreparacionTapaStock::updateOrCreate(['preparacion_id'=>$prep->id,'gramaje_id'=>$gramaje->id],['stock'=>$qty]);
            }
            return redirect()->back()->with('success', "Stock de tapas de '{$prep->nombre}' actualizado.");
        }
        $request->validate(['nuevo_stock'=>'required|numeric|min:0']);
        $anterior=(float)$prep->stock; $nuevo=(float)$request->nuevo_stock;
        $prep->update(['stock'=>$nuevo]);
        return redirect()->back()->with('success', "Stock de '{$prep->nombre}' ajustado de {$anterior} a {$nuevo}.");
    }
}
