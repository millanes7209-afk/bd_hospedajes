<?php

namespace App\Http\Controllers;

use App\Models\Carrito;
use App\Models\CierreDiario;
use App\Models\Compra;
use App\Models\Insumo;
use App\Models\Horneado;
use App\Models\Preparacion;
use App\Models\TapaGramaje;
use App\Models\VarianteSaltena;
use App\Services\BovedaService;
use App\Services\ProyeccionVentasService;
use App\Services\SchemaSyncService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    protected $bovedaService;
    protected $proyeccionService;

    public function __construct(BovedaService $bovedaService, ProyeccionVentasService $proyeccionService)
    {
        $this->bovedaService = $bovedaService;
        $this->proyeccionService = $proyeccionService;
    }

    public function index(Request $request)
    {
        SchemaSyncService::ensureUpdatedColumns();

        $tab = $request->get('tab', 'resumen') === 'reporte' ? 'reporte' : 'resumen';
        $fechaProyeccion = $request->get('fecha_proyeccion', Carbon::tomorrow()->format('Y-m-d'));
        $carritoId = $request->get('carrito_id');
        $tempMin = $request->get('temp_min');
        $tempMax = $request->get('temp_max');

        $proyeccion = $this->proyeccionService->obtenerProyeccion($fechaProyeccion, $carritoId, $tempMin, $tempMax);

        if ($request->ajax()) {
            return response()->json($proyeccion);
        }

        $saldoBoveda = $this->bovedaService->getSaldoActual();
        $totalCarritos = Carrito::where('activo', true)->count();
        $totalCierresInconsistentes = CierreDiario::where('inconsistente', true)->count();
        $totalUltimasCompras = Compra::count();

        $ultimosCierres = CierreDiario::with(['carrito', 'detalles.variante'])
            ->orderBy('fecha', 'desc')
            ->orderBy('id', 'desc')
            ->limit(5)
            ->get();

        $cierresInconsistentesList = CierreDiario::with(['carrito', 'detalles.variante'])
            ->where('inconsistente', true)
            ->orderBy('fecha', 'desc')
            ->limit(5)
            ->get();

        $variantesMargen = VarianteSaltena::with([
            'recetas.insumo.preciosHistorial',
            'recetas.preparacion.receta.insumo.preciosHistorial',
        ])
        ->where('activo', true)
        ->orderBy('nombre')
        ->get();

        $fechaReporte = $request->input('fecha_reporte', Carbon::now('America/La_Paz')->toDateString());
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaReporte)) $fechaReporte = Carbon::now('America/La_Paz')->toDateString();
        $saltenasReporte = VarianteSaltena::orderBy('nombre')->get();
        $saltenasMalasReporte = Horneado::whereDate('fecha', $fechaReporte)
            ->selectRaw('variante_id, SUM(cantidad_malas) as cantidad_malas')
            ->groupBy('variante_id')->pluck('cantidad_malas', 'variante_id');
        $gramajesReporte = TapaGramaje::where('activo', true)->orderBy('gramos')->get();
        $preparacionesReporte = Preparacion::with('tapasStock.gramaje')->orderBy('tipo_preparacion')->orderBy('nombre')->get();
        $insumosReporte = Insumo::orderBy('nombre')->get();

        return view('dashboard', compact(
            'tab',
            'saltenasReporte',
            'saltenasMalasReporte',
            'fechaReporte',
            'gramajesReporte',
            'preparacionesReporte',
            'insumosReporte',
            'saldoBoveda',
            'totalCarritos',
            'totalCierresInconsistentes',
            'totalUltimasCompras',
            'ultimosCierres',
            'cierresInconsistentesList',
            'proyeccion',
            'variantesMargen'
        ));
    }
}

