<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BovedaController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\CarritoController;
use App\Http\Controllers\InsumoController;
use App\Http\Controllers\PreparacionController;
use App\Http\Controllers\VarianteSaltenaController;
use App\Http\Controllers\PromocionController;
use App\Http\Controllers\CierreDiarioController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DespachoController;
use App\Http\Controllers\ProduccionController;
use App\Http\Controllers\TapaGramajeController;

// Rutas Públicas
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.post');

// Rutas Protegidas
Route::middleware(['auth'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Bóveda Central (Caja Única)
    Route::get('/boveda', [BovedaController::class, 'index'])->name('boveda.index');

    // Compras & Historial de Precios
    Route::get('/compras', [CompraController::class, 'index'])->name('compras.index');
    Route::post('/compras', [CompraController::class, 'store'])->name('compras.store');

    // Carritos (Puntos de Venta & Monitor en Vivo)
    Route::get('/carritos', [CarritoController::class, 'index'])->name('carritos.index');
    Route::get('/carritos/estado-vivo', [CarritoController::class, 'estadoVivo'])->name('carritos.estado_vivo');
    Route::post('/carritos', [CarritoController::class, 'store'])->name('carritos.store');
    Route::get('/carritos/toggle/{id}', [CarritoController::class, 'toggleEstado'])->name('carritos.toggle');

    // Catálogo Unificado: Productos & Recetas (Variantes, Preparaciones, Insumos)
    Route::get('/productos', [\App\Http\Controllers\ProductoController::class, 'index'])->name('productos.index');

    // Insumos (CRUD Completo + Pelado + Salidas — Pestaña dentro de CAJA)
    Route::get('/insumos', [InsumoController::class, 'index'])->name('insumos.index');
    Route::post('/insumos', [InsumoController::class, 'store'])->name('insumos.store');
    Route::post('/insumos/pelar', [InsumoController::class, 'pelar'])->name('insumos.pelar');
    Route::post('/insumos/salida', [InsumoController::class, 'registrarSalida'])->name('insumos.salida');
    Route::delete('/insumos/movimiento/{id}', [InsumoController::class, 'destroyMovimiento'])->name('insumos.movimiento.destroy');
    Route::put('/insumos/{id}', [InsumoController::class, 'update'])->name('insumos.update');
    Route::delete('/insumos/{id}', [InsumoController::class, 'destroy'])->name('insumos.destroy');

    // Preparaciones Intermedias (Masa / Rinde)
    Route::get('/preparaciones', function () {
        return redirect()->route('productos.index', ['tab' => 'preparaciones']);
    })->name('preparaciones.index');
    Route::post('/preparaciones', [PreparacionController::class, 'store'])->name('preparaciones.store');
    Route::put('/preparaciones/{id}', [PreparacionController::class, 'update'])->name('preparaciones.update');
    Route::delete('/preparaciones/{id}', [PreparacionController::class, 'destroy'])->name('preparaciones.destroy');

    // Variantes de Salteña & Receta (Costeo Dinámico)
    Route::get('/variantes', function () {
        return redirect()->route('productos.index', ['tab' => 'variantes']);
    })->name('variantes.index');
    Route::post('/variantes', [VarianteSaltenaController::class, 'store'])->name('variantes.store');
    Route::put('/variantes/{id}', [VarianteSaltenaController::class, 'update'])->name('variantes.update');
    Route::delete('/variantes/{id}', [VarianteSaltenaController::class, 'destroy'])->name('variantes.destroy');
    Route::post('/variantes/{id}/toggle', [VarianteSaltenaController::class, 'toggle'])->name('variantes.toggle');

    // Producción Central: Preparaciones & Armado en 2 Tiempos (COCINA)
    Route::get('/produccion', [ProduccionController::class, 'index'])->name('produccion.index');
    Route::post('/produccion/tanda', [ProduccionController::class, 'storeTanda'])->name('produccion.tanda.store');
    Route::post('/produccion/gramajes', [TapaGramajeController::class, 'store'])->name('produccion.gramajes.store');
    Route::delete('/produccion/tanda/{id}', [ProduccionController::class, 'destroyTanda'])->name('produccion.tanda.destroy');
    Route::post('/produccion/armado', [ProduccionController::class, 'storeArmado'])->name('produccion.armado.store');
    Route::post('/produccion/hornear', [ProduccionController::class, 'storeHorneado'])->name('produccion.horneado.store');
    Route::delete('/produccion/horneado/{id}', [ProduccionController::class, 'destroyHorneado'])->name('produccion.horneado.destroy');
    Route::delete('/produccion/armado/{id}', [ProduccionController::class, 'destroyArmado'])->name('produccion.armado.destroy');
    Route::post('/produccion/ajuste/{id}', [ProduccionController::class, 'ajustarStock'])->name('produccion.ajuste');

    // Promociones Explícitas (Combos 3x10Bs — Pestaña dentro de RECETAS)
    Route::get('/promociones', function () {
        return redirect()->route('productos.index', ['tab' => 'promos']);
    })->name('promociones.index');
    Route::post('/promociones', [PromocionController::class, 'store'])->name('promociones.store');
    Route::put('/promociones/{id}', [PromocionController::class, 'update'])->name('promociones.update');
    Route::delete('/promociones/{id}', [PromocionController::class, 'destroy'])->name('promociones.destroy');
    Route::post('/promociones/{id}/toggle', [PromocionController::class, 'toggle'])->name('promociones.toggle');

    // Cierres Diarios & Validación de Inconsistencias
    Route::get('/cierres', [CierreDiarioController::class, 'index'])->name('cierres.index');
    Route::post('/cierres', [CierreDiarioController::class, 'store'])->name('cierres.store');
    Route::post('/cierres/{id}/aprobar', [CierreDiarioController::class, 'aprobar'])->name('cierres.aprobar');
    Route::post('/cierres/{id}/rechazar', [CierreDiarioController::class, 'rechazar'])->name('cierres.rechazar');
    Route::get('/cierres/eliminar/{id}', [CierreDiarioController::class, 'destroy'])->name('cierres.destroy');

    // Notificaciones de Cierres Remotos Pendientes en tiempo real
    Route::get('/api/notificaciones/pendientes', function () {
        \App\Services\SchemaSyncService::ensureUpdatedColumns();

        $cierres = \App\Models\CierreDiario::with(['carrito', 'detalles.variante', 'detalles.promocionesDetalle.promocion'])
            ->where('estado', 'pendiente')
            ->where('origen', 'remoto')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'count' => $cierres->count(),
            'cierres' => $cierres->map(function ($c) {
                $totalVendidas = $c->detalles->sum(function ($d) {
                    $promos = $d->promocionesDetalle->sum(fn($p) => (int) $p->paquetes_vendidos * (int) ($p->promocion->unidades_por_paquete ?? 0));
                    return (int) $d->cantidad_vendida_normal + $promos;
                });
                $totalSobrantes = (int) $c->detalles->sum('cantidad_sobrante');
                return [
                    'id' => $c->id,
                    'carrito' => $c->carrito->nombre ?? 'Carrito',
                    'fecha' => \Carbon\Carbon::parse($c->fecha)->format('d/m/Y'),
                    'total' => number_format($c->monto_real, 2),
                    'efectivo' => number_format($c->dinero_efectivo, 2),
                    'qr' => number_format($c->dinero_qr, 2),
                    'total_vendidas' => (int) $totalVendidas,
                    'total_sobrantes' => $totalSobrantes,
                    'observaciones' => $c->observaciones,
                    'variantes' => $c->detalles->map(fn($d) => [
                        'nombre' => $d->variante->nombre ?? 'Salteña',
                        'vendidas' => (int) $d->cantidad_vendida_normal,
                        'sobrantes' => (int) $d->cantidad_sobrante,
                    ]),
                ];
            })
        ]);
    })->name('notificaciones.pendientes');

    // Despachos Diarios (Central -> Carritos)
    Route::get('/despachos', [DespachoController::class, 'index'])->name('despachos.index');
    Route::get('/despachos/crear', [DespachoController::class, 'create'])->name('despachos.create');
    Route::post('/despachos', [DespachoController::class, 'store'])->name('despachos.store');
    Route::delete('/despachos/{id}', [DespachoController::class, 'destroy'])->name('despachos.destroy');

    // Usuarios del Sistema & Cambio de Contraseña Propia
    Route::get('/usuarios', [UserController::class, 'index'])->name('usuarios.index');
    Route::post('/usuarios/password', [UserController::class, 'updatePassword'])->name('usuarios.password.update');
});
