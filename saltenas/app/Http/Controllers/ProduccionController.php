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

        $masas = $preparaciones
            ->filter(fn($p) => strtolower($p->tipo ?? 'masa') === 'masa' && $p->tapasStock->sum('stock') > 0)
            ->values();
        $jigotes = $preparaciones
            ->filter(fn($p) => strtolower($p->tipo ?? 'masa') === 'jigote' && (float)$p->stock > 0)
            ->values();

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
            'fecha' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.variante_id' => 'required|integer|distinct|exists:variantes_saltena,id',
            'items.*.cantidad_armada' => 'required|integer|min:1',
            'observaciones' => 'nullable|string|max:500',
        ]);

        $items = collect($request->input('items'))->values();
        $variantes = VarianteSaltena::with('recetas.insumo', 'recetas.preparacion')
            ->whereIn('id', $items->pluck('variante_id')->map(fn($id) => (int)$id))->get()->keyBy('id');
        $planes = []; $tapasRequeridas = []; $jigotesRequeridos = []; $insumosRequeridos = [];

        foreach ($items as $index => $item) {
            $var = $variantes->get((int)$item['variante_id']);
            if (!$var) continue;
            $cantidad = (int)$item['cantidad_armada'];
            $recetaMasa = $var->recetas->first(fn($r) => $r->tipo_componente === 'preparacion' && $r->preparacion && strtolower($r->preparacion->tipo ?? '') === 'masa');
            $recetaJigote = $var->recetas->first(fn($r) => $r->tipo_componente === 'preparacion' && $r->preparacion && strtolower($r->preparacion->tipo ?? '') === 'jigote');
            if (!$recetaMasa || !$recetaJigote) {
                $faltante = !$recetaMasa ? 'masa' : 'jigote';
                throw \Illuminate\Validation\ValidationException::withMessages(["items.{$index}.variante_id" => "La receta de {$var->nombre} no tiene un {$faltante} vinculado."]);
            }
            $masa = $recetaMasa->preparacion; $jigote = $recetaJigote->preparacion;
            $gramos = (float)($recetaMasa->gramos_por_tapa ?: 45);
            $gramaje = TapaGramaje::where('activo', true)->where('gramos', $gramos)->first();
            if (!$gramaje) throw \Illuminate\Validation\ValidationException::withMessages(["items.{$index}.variante_id" => "No está registrado el gramaje de {$gramos} g para {$var->nombre}."]);
            $tapas = $cantidad * (float)($recetaMasa->cantidad_usada ?: 1);
            $porciones = $cantidad * (float)($recetaJigote->cantidad_usada ?: 1);
            $tapaKey = $masa->id . ':' . $gramaje->id;
            $tapasRequeridas[$tapaKey] = ($tapasRequeridas[$tapaKey] ?? 0) + $tapas;
            $jigotesRequeridos[$jigote->id] = ($jigotesRequeridos[$jigote->id] ?? 0) + $porciones;
            $insumosLinea = [];
            foreach ($var->recetas->where('tipo_componente', 'insumo') as $recetaInsumo) {
                if (!$recetaInsumo->insumo) continue;
                $cantidadInsumo = $recetaInsumo->insumo->cantidadBruta((float)$recetaInsumo->cantidad_usada * $cantidad);
                if ($cantidadInsumo <= 0) continue;
                $id = (int)$recetaInsumo->insumo_id;
                $insumosRequeridos[$id] = ($insumosRequeridos[$id] ?? 0) + $cantidadInsumo;
                $insumosLinea[] = ['receta' => $recetaInsumo, 'cantidad' => $cantidadInsumo];
            }
            $planes[] = compact('var', 'cantidad', 'masa', 'jigote', 'gramaje', 'gramos', 'tapas', 'porciones', 'insumosLinea');
        }

        $resumen = [];
        DB::transaction(function () use ($request, $planes, $tapasRequeridas, $jigotesRequeridos, $insumosRequeridos, &$resumen) {
            $stocksTapas = PreparacionTapaStock::whereIn('preparacion_id', collect($planes)->pluck('masa')->pluck('id')->unique())
                ->orderBy('preparacion_id')->orderBy('gramaje_id')->lockForUpdate()->get()
                ->keyBy(fn($row) => $row->preparacion_id . ':' . $row->gramaje_id);
            foreach ($tapasRequeridas as $key => $cantidad) {
                $stock = $stocksTapas->get($key); $disponible = (float)($stock?->stock ?? 0);
                if (!$stock || $cantidad > $disponible) throw \Illuminate\Validation\ValidationException::withMessages(['items' => "Faltan tapas de ese tamaño: necesitas {$cantidad} y hay {$disponible}."]);
            }
            $stocksJigote = Preparacion::whereIn('id', array_keys($jigotesRequeridos))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($jigotesRequeridos as $id => $cantidad) {
                $prep = $stocksJigote->get($id); $disponible = (float)($prep?->stock ?? 0);
                if (!$prep || $cantidad > $disponible + 0.000001) throw \Illuminate\Validation\ValidationException::withMessages(['items' => 'No hay suficientes porciones de ' . ($prep?->nombre ?? 'jigote') . ". Necesitas {$cantidad} y hay {$disponible}."]);
            }
            $stocksInsumos = Insumo::whereIn('id', array_keys($insumosRequeridos))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($insumosRequeridos as $id => $cantidad) {
                $insumo = $stocksInsumos->get($id); $disponible = (float)($insumo?->stock_actual ?? 0);
                if (!$insumo || $cantidad > $disponible + 0.000001) throw \Illuminate\Validation\ValidationException::withMessages(['items' => ($insumo?->nombre ?? 'Insumo') . ": necesitas {$cantidad} y hay {$disponible}."]);
            }
            $stocksVariantes = VarianteSaltena::whereIn('id', collect($planes)->pluck('var')->pluck('id')->unique())->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($tapasRequeridas as $key => $cantidad) $stocksTapas->get($key)->decrement('stock', $cantidad);
            foreach ($jigotesRequeridos as $id => $cantidad) {
                $prep = $stocksJigote->get($id);
                $prep->update(['stock' => max(0, (float)$prep->stock - $cantidad)]);
            }
            foreach ($insumosRequeridos as $id => $cantidad) $stocksInsumos->get($id)->decrement('stock_actual', round($cantidad, 6));

            foreach ($planes as $plan) {
                $var = $stocksVariantes->get($plan['var']->id);
                $var->increment('stock_armadas', $plan['cantidad']);
                $costo = $plan['tapas'] * $plan['masa']->costoEnFecha() * ($plan['gramos'] / 45)
                    + $plan['porciones'] * $plan['jigote']->costoEnFecha();
                $insumosDescontados = [];
                foreach ($plan['insumosLinea'] as $linea) {
                    $receta = $linea['receta']; $cantidad = $linea['cantidad'];
                    $costo += $cantidad * (float)$receta->insumo->ultimo_precio;
                    $insumosDescontados[] = ['insumo_id'=>$receta->insumo_id,'nombre'=>$receta->insumo->nombre,'unidad'=>strtolower($receta->insumo->unidad_medida ?? 'unidad'),'cantidad'=>round($cantidad,4)];
                }
                ProduccionArmado::create([
                    'fecha'=>$request->fecha,'variante_id'=>$var->id,'cantidad_armada'=>$plan['cantidad'],
                    'tapa_preparacion_id'=>$plan['masa']->id,'tapas_usadas'=>$plan['tapas'],'gramos_tapa'=>$plan['gramos'],'merma_tapas'=>0,
                    'jigote_preparacion_id'=>$plan['jigote']->id,'jigote_porciones_usadas'=>$plan['porciones'],
                    'costo_total_armado'=>$costo,'insumos_descontados_json'=>$insumosDescontados ?: null,'observaciones'=>$request->observaciones,
                ]);
                $resumen[] = $plan['cantidad'] . ' ' . $var->nombre;
            }
        });
        return redirect()->route('produccion.index', ['tab'=>'armado'])->with('success', 'Armado registrado: ' . implode(', ', $resumen) . ' salteñas crudas.');
    }

    /** Registra todas las piezas que entraron al horno como buenas o malas. */
    public function storeHorneado(Request $request)
    {
        SchemaSyncService::ensureUpdatedColumns();
        $request->validate([
            'fecha' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.variante_id' => 'required|integer|distinct|exists:variantes_saltena,id',
            'items.*.cantidad_entrada' => 'required|integer|min:1',
            'items.*.cantidad_buenas' => 'required|integer|min:0',
            'items.*.cantidad_malas' => 'required|integer|min:0',
            'observaciones' => 'nullable|string|max:500',
        ]);
        $items = collect($request->input('items'));
        foreach ($items as $index => $item) {
            $entrada = (int)($item['cantidad_entrada'] ?? 0);
            $buenas = (int)($item['cantidad_buenas'] ?? 0);
            $malas = (int)($item['cantidad_malas'] ?? 0);
            if ($buenas + $malas !== $entrada) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "items.{$index}.cantidad_buenas" => 'En cada tipo, las buenas y malas deben sumar lo que entró al horno.',
                ]);
            }
        }

        $nombresHorneados = [];
        DB::transaction(function () use ($request, $items, &$nombresHorneados) {
            $variantes = VarianteSaltena::whereIn('id', $items->pluck('variante_id')->map(fn($id) => (int)$id))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($items as $item) {
                $entrada = (int)$item['cantidad_entrada'];
                $buenas = (int)$item['cantidad_buenas'];
                $malas = (int)$item['cantidad_malas'];
                $var = $variantes->get((int)$item['variante_id']);
                if (!$var || (int)$var->stock_armadas < $entrada) {
                    $nombre = $var?->nombre ?? 'La salteña elegida';
                    $disponible = (int)($var?->stock_armadas ?? 0);
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items' => "{$nombre}: solo hay {$disponible} crudas disponibles.",
                    ]);
                }
                $var->decrement('stock_armadas', $entrada);
                $var->increment('stock_listas', $buenas);
                Horneado::create([
                    'fecha' => $request->fecha,
                    'variante_id' => $var->id,
                    'cantidad_entrada' => $entrada,
                    'cantidad_buenas' => $buenas,
                    'cantidad_malas' => $malas,
                    'observaciones' => $request->observaciones,
                ]);
                $nombresHorneados[] = "{$buenas} {$var->nombre} buenas";
            }
        });
        return redirect()->route('produccion.index',['tab'=>'hornear'])->with('success', 'Horneado registrado: ' . implode(', ', $nombresHorneados) . '.');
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
