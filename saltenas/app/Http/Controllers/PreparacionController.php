<?php

namespace App\Http\Controllers;

use App\Models\Insumo;
use App\Models\InsumoUnidad;
use App\Models\Preparacion;
use App\Models\PreparacionReceta;
use App\Services\SchemaSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PreparacionController extends Controller
{
    public function index()
    {
        SchemaSyncService::ensureUpdatedColumns();

        $preparaciones = Preparacion::with(['receta.insumo.preciosHistorial'])->orderBy('nombre')->get();
        $insumos = Insumo::orderBy('nombre')->get();

        return view('preparaciones.index', compact('preparaciones', 'insumos'));
    }

    public function store(Request $request)
    {
        SchemaSyncService::ensureUpdatedColumns();

        if ($request->has('rinde_cantidad')) {
            $request->merge([
                'rinde_cantidad' => str_replace(',', '.', (string)$request->rinde_cantidad)
            ]);
        }

        $isJson = $request->ajax() || $request->wantsJson();

        try {
            $request->validate([
                'nombre' => 'required|string|max:255',
                'tipo_preparacion' => 'nullable|in:masa,jigote',
                'rinde_cantidad' => 'required|numeric|min:0.01',
                'insumos' => 'required|array|min:1',
                'insumos.*.insumo_id' => 'required|exists:insumos,id',
                'insumos.*.cantidad_usada' => 'required|numeric|min:0.0001',
            ], [
                'nombre.required' => 'El nombre de la preparación (ej. Masa o Jigote) es obligatorio.',
                'rinde_cantidad.required' => 'El rendimiento (cantidad de salteñas/porciones) es obligatorio.',
                'rinde_cantidad.min' => 'El rendimiento debe ser mayor a 0.',
                'insumos.required' => 'Debes agregar al menos un insumo a la preparación.',
                'insumos.*.cantidad_usada.required' => 'Debes indicar la cantidad de cada insumo.',
            ]);

            $tipo = $request->input('tipo_preparacion', 'masa');
            if (!in_array($tipo, ['masa', 'jigote'])) {
                $nombreLow = strtolower($request->nombre);
                $tipo = (str_contains($nombreLow, 'jigote') || str_contains($nombreLow, 'relleno') || str_contains($nombreLow, 'queso') || str_contains($nombreLow, 'carne') || str_contains($nombreLow, 'pollo')) ? 'jigote' : 'masa';
            }

            $prep = null;
            DB::transaction(function () use ($request, $tipo, &$prep) {
                $prep = Preparacion::create([
                    'nombre' => trim($request->nombre),
                    'tipo_preparacion' => $tipo,
                    'rinde_cantidad' => (float)$request->rinde_cantidad,
                    'stock_actual' => 0,
                ]);

                $this->guardarRecetaItems($prep, $request->insumos);
            });

            if ($isJson) {
                return response()->json([
                    'success' => true,
                    'message' => 'Preparación creada exitosamente.',
                    'preparacion' => $prep->load('receta.insumo.preciosHistorial'),
                ], 200);
            }

            return redirect()->route('productos.index', ['tab' => 'preparaciones'])
                ->with('success', "Preparación '{$prep->nombre}' guardada exitosamente.");

        } catch (\Illuminate\Validation\ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first() ?? 'Error de validación.';
            if ($isJson) {
                return response()->json([
                    'success' => false,
                    'error' => $firstError,
                    'errors' => $e->errors(),
                ], 422);
            }
            return redirect()->route('productos.index', ['tab' => 'preparaciones'])
                ->withErrors($e->validator)
                ->withInput()
                ->with('error', 'Error al crear la preparación: ' . $firstError);
        } catch (\Throwable $e) {
            if ($isJson) {
                return response()->json([
                    'success' => false,
                    'error' => 'Error en base de datos: ' . $e->getMessage(),
                ], 500);
            }
            return redirect()->route('productos.index', ['tab' => 'preparaciones'])
                ->withInput()
                ->with('error', 'Error al crear la preparación: ' . $e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        SchemaSyncService::ensureUpdatedColumns();

        if ($request->has('rinde_cantidad')) {
            $request->merge([
                'rinde_cantidad' => str_replace(',', '.', (string)$request->rinde_cantidad)
            ]);
        }

        $isJson = $request->ajax() || $request->wantsJson();

        try {
            $request->validate([
                'nombre' => 'required|string|max:255',
                'tipo_preparacion' => 'nullable|in:masa,jigote',
                'rinde_cantidad' => 'required|numeric|min:0.01',
                'insumos' => 'required|array|min:1',
                'insumos.*.insumo_id' => 'required|exists:insumos,id',
                'insumos.*.cantidad_usada' => 'required|numeric|min:0.0001',
            ]);

            $prep = Preparacion::findOrFail($id);
            $tipo = $request->input('tipo_preparacion', $prep->tipo_preparacion ?? 'masa');

            DB::transaction(function () use ($request, $prep, $tipo) {
                $prep->update([
                    'nombre' => trim($request->nombre),
                    'tipo_preparacion' => $tipo,
                    'rinde_cantidad' => (float)$request->rinde_cantidad,
                ]);

                PreparacionReceta::where('preparacion_id', $prep->id)->delete();

                $this->guardarRecetaItems($prep, $request->insumos);
            });

            if ($isJson) {
                return response()->json([
                    'success' => true,
                    'message' => 'Preparación actualizada exitosamente.',
                    'preparacion' => $prep->fresh()->load('receta.insumo.preciosHistorial'),
                ], 200);
            }

            return redirect()->route('productos.index', ['tab' => 'preparaciones'])
                ->with('success', 'Preparación actualizada exitosamente.');

        } catch (\Illuminate\Validation\ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first() ?? 'Error de validación.';
            if ($isJson) {
                return response()->json([
                    'success' => false,
                    'error' => $firstError,
                    'errors' => $e->errors(),
                ], 422);
            }
            return redirect()->route('productos.index', ['tab' => 'preparaciones'])
                ->withErrors($e->validator)
                ->withInput()
                ->with('error', 'Error al actualizar la preparación: ' . $firstError);
        } catch (\Throwable $e) {
            if ($isJson) {
                return response()->json([
                    'success' => false,
                    'error' => 'Error en base de datos: ' . $e->getMessage(),
                ], 500);
            }
            return redirect()->route('productos.index', ['tab' => 'preparaciones'])
                ->withInput()
                ->with('error', 'Error al actualizar la preparación: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        SchemaSyncService::ensureUpdatedColumns();

        try {
            $prep = Preparacion::findOrFail($id);
            $nombre = $prep->nombre;
            $prep->delete();

            return redirect()->route('productos.index', ['tab' => 'preparaciones'])
                ->with('success', "Preparación '{$nombre}' eliminada correctamente.");
        } catch (\Throwable $e) {
            return redirect()->route('productos.index', ['tab' => 'preparaciones'])
                ->with('error', 'Error al eliminar la preparación: ' . $e->getMessage());
        }
    }

    /**
     * Guarda los ingredientes de una preparación preservando la unidad ingresada
     * (cajita, sobre, cucharilla, bolsa, kg, g, bs) y soportando el modo por valor en Bs.
     */
    private function guardarRecetaItems(Preparacion $prep, array $items): void
    {
        foreach ($items as $item) {
            $cantIngresada = (float)str_replace(',', '.', (string)($item['cantidad_usada'] ?? 0));
            $insumoId = (int)($item['insumo_id'] ?? 0);
            $unidadRaw = InsumoUnidad::normalizarNombre((string)($item['unidad_ingresada'] ?? ''));

            if ($cantIngresada <= 0 || $insumoId <= 0) {
                continue;
            }

            $insumo = Insumo::with('unidades')->find($insumoId);
            if (!$insumo) {
                continue;
            }

            if ($unidadRaw === 'bs') {
                PreparacionReceta::create([
                    'preparacion_id' => $prep->id,
                    'insumo_id' => $insumo->id,
                    'cantidad_usada' => 0,
                    'cantidad_ingresada' => round($cantIngresada, 4),
                    'unidad_ingresada' => 'bs',
                    'modo_calculo' => 'monto_bs',
                    'monto_fijo_bs' => round($cantIngresada, 4),
                ]);
                continue;
            }

            $unidadGuardar = $unidadRaw !== '' ? $unidadRaw : InsumoUnidad::normalizarNombre((string)$insumo->unidad_medida);
            $cantBase = $insumo->convertirAUnidadBase($cantIngresada, $unidadGuardar);

            PreparacionReceta::create([
                'preparacion_id' => $prep->id,
                'insumo_id' => $insumo->id,
                'cantidad_usada' => round($cantBase, 6),
                'cantidad_ingresada' => round($cantIngresada, 4),
                'unidad_ingresada' => $unidadGuardar,
                'modo_calculo' => 'cantidad',
                'monto_fijo_bs' => null,
            ]);
        }
    }

    /**
     * Convierte una cantidad ingresada en receta (ej. 3 kg, 500 g, 6 u)
     * hacia la unidad base del insumo en almacén (ej. quintal, arroba, cuartilla, libra, kg, docena, maple).
     */
    private function convertirAUnidadBase(float $cantidad, string $unidadIngresada, string $unidadBase): float
    {
        $norm = function (string $u): string {
            $s = strtolower(trim($u));
            return match ($s) {
                'kg', 'kilo', 'kilos', 'kilogramo', 'kilogramos' => 'kg',
                'g', 'gr', 'gramo', 'gramos' => 'g',
                'libra', 'libras', 'lb' => 'libra',
                'cuartilla', 'cuartillas', 'ctll' => 'cuartilla',
                'arroba', 'arrobas', 'arr' => 'arroba',
                'quintal', 'quintales', 'qq' => 'quintal',
                'litro', 'litros', 'lt', 'l' => 'litro',
                'ml', 'mililitro', 'mililitros' => 'ml',
                'unidad', 'unidades', 'und', 'u' => 'unidad',
                'docena', 'docenas', 'doc' => 'docena',
                'maple', 'maples', 'mpl' => 'maple',
                default => $s,
            };
        };

        $ing = $norm($unidadIngresada);
        $base = $norm($unidadBase);
        if ($ing === '' || $ing === $base) {
            return $cantidad;
        }

        $pesoKg = [
            'kg' => 1.0,
            'g' => 0.001,
            'libra' => 0.5,
            'cuartilla' => 2.875,
            'arroba' => 11.5,
            'quintal' => 46.0,
        ];
        if (isset($pesoKg[$ing], $pesoKg[$base])) {
            return $cantidad * ($pesoKg[$ing] / $pesoKg[$base]);
        }

        $volLt = [
            'litro' => 1.0,
            'ml' => 0.001,
        ];
        if (isset($volLt[$ing], $volLt[$base])) {
            return $cantidad * ($volLt[$ing] / $volLt[$base]);
        }

        $contU = [
            'unidad' => 1.0,
            'docena' => 12.0,
            'maple' => 30.0,
        ];
        if (isset($contU[$ing], $contU[$base])) {
            return $cantidad * ($contU[$ing] / $contU[$base]);
        }

        return $cantidad;
    }
}
