<?php

namespace App\Http\Controllers;

use App\Models\Insumo;
use App\Models\Preparacion;
use App\Models\VariantePrecioHistorial;
use App\Models\VarianteReceta;
use App\Models\VarianteSaltena;
use App\Models\TapaGramaje;
use App\Services\SchemaSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class VarianteSaltenaController extends Controller
{
    public function index()
    {
        SchemaSyncService::ensureUpdatedColumns();

        $variantes = VarianteSaltena::with([
            'recetas.insumo.preciosHistorial',
            'recetas.preparacion.receta.insumo.preciosHistorial',
            'promociones'
        ])->orderBy('nombre')->get();

        $insumos = Insumo::orderBy('nombre')->get();
        $preparaciones = Preparacion::orderBy('nombre')->get();

        return view('variantes.index', compact('variantes', 'insumos', 'preparaciones'));
    }

    public function store(Request $request)
    {
        SchemaSyncService::ensureUpdatedColumns();

        if ($request->has('precio_venta')) {
            $request->merge([
                'precio_venta' => str_replace(',', '.', (string)$request->precio_venta)
            ]);
        }

        $isJson = $request->ajax() || $request->wantsJson();

        try {
            $request->validate([
                'nombre' => 'required|string|max:255',
                'precio_venta' => 'required|numeric|min:0.01',
                'componentes' => 'nullable|array',
                'componentes.*.gramos_por_tapa' => ['nullable', 'numeric', Rule::in(TapaGramaje::where('activo', true)->pluck('gramos')->map(fn($g)=>(float)$g)->all())],
            ], [
                'nombre.required' => 'El nombre de la salteña es obligatorio.',
                'precio_venta.required' => 'El precio de venta al público es obligatorio.',
                'precio_venta.numeric' => 'El precio de venta debe ser un número válido (ej. 8.00).',
                'precio_venta.min' => 'El precio de venta debe ser mayor a 0.',
            ]);

            $createdVar = null;
            DB::transaction(function () use ($request, &$createdVar) {
                $createdVar = VarianteSaltena::create([
                    'nombre' => trim($request->nombre),
                    'precio_venta' => (float)$request->precio_venta,
                    'activo' => true,
                ]);

                VariantePrecioHistorial::create([
                    'variante_id' => $createdVar->id,
                    'precio_anterior' => null,
                    'precio_nuevo' => (float)$request->precio_venta,
                    'user_id' => Auth::id(),
                    'motivo' => 'Precio inicial',
                ]);

                if ($request->has('componentes') && is_array($request->componentes)) {
                    $this->guardarComponentes($createdVar->id, $request->componentes);
                }
            });

            if ($isJson) {
                return response()->json([
                    'success' => true,
                    'message' => 'Variante de Salteña creada exitosamente.',
                    'variante' => $createdVar->fresh()->load([
                        'recetas.insumo.preciosHistorial',
                        'recetas.preparacion.receta.insumo.preciosHistorial'
                    ]),
                ], 200);
            }

            return redirect()->route('productos.index', ['tab' => 'variantes'])
                ->with('success', 'Variante de Salteña creada exitosamente.');

        } catch (\Illuminate\Validation\ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first() ?? 'Error de validación.';
            if ($isJson) {
                return response()->json([
                    'success' => false,
                    'error' => $firstError,
                    'errors' => $e->errors(),
                ], 422);
            }
            return redirect()->route('productos.index', ['tab' => 'variantes'])
                ->withErrors($e->validator)
                ->withInput()
                ->with('error', 'Error al registrar la variante: ' . $firstError);
        } catch (\Throwable $e) {
            if ($isJson) {
                return response()->json([
                    'success' => false,
                    'error' => 'Error en base de datos: ' . $e->getMessage(),
                ], 500);
            }
            return redirect()->route('productos.index', ['tab' => 'variantes'])
                ->withInput()
                ->with('error', 'Error al registrar la variante: ' . $e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        SchemaSyncService::ensureUpdatedColumns();

        if ($request->has('precio_venta')) {
            $request->merge([
                'precio_venta' => str_replace(',', '.', (string)$request->precio_venta)
            ]);
        }

        $isJson = $request->ajax() || $request->wantsJson();

        try {
            $request->validate([
                'nombre' => 'required|string|max:255',
                'precio_venta' => 'required|numeric|min:0.01',
                'componentes' => 'nullable|array',
                'componentes.*.gramos_por_tapa' => ['nullable', 'numeric', Rule::in(TapaGramaje::where('activo', true)->pluck('gramos')->map(fn($g)=>(float)$g)->all())],
            ], [
                'nombre.required' => 'El nombre de la variante es obligatorio.',
                'precio_venta.required' => 'El precio de venta es obligatorio.',
                'precio_venta.numeric' => 'El precio de venta debe ser un número válido.',
            ]);

            $var = VarianteSaltena::findOrFail($id);
            $precioAnterior = round((float)$var->precio_venta, 2);
            $precioNuevo = round((float)$request->precio_venta, 2);

            DB::transaction(function () use ($request, $var, $precioAnterior, $precioNuevo) {
                $var->update([
                    'nombre' => trim($request->nombre),
                    'precio_venta' => $precioNuevo,
                ]);

                if ($precioAnterior !== $precioNuevo) {
                    VariantePrecioHistorial::create([
                        'variante_id' => $var->id,
                        'precio_anterior' => $precioAnterior,
                        'precio_nuevo' => $precioNuevo,
                        'user_id' => Auth::id(),
                        'motivo' => trim((string)$request->input('motivo_precio', '')) ?: null,
                    ]);
                }

                if ($request->has('componentes') || $request->boolean('sync_componentes')) {
                    VarianteReceta::where('variante_id', $var->id)->delete();
                    if (is_array($request->componentes)) {
                        $this->guardarComponentes($var->id, $request->componentes);
                    }
                }
            });

            if ($isJson) {
                return response()->json([
                    'success' => true,
                    'message' => "Salteña '{$var->nombre}' actualizada correctamente.",
                    'variante' => $var->fresh()->load([
                        'recetas.insumo.preciosHistorial',
                        'recetas.preparacion.receta.insumo.preciosHistorial'
                    ]),
                ], 200);
            }

            return redirect()->route('productos.index', ['tab' => 'variantes'])
                ->with('success', "Salteña '{$var->nombre}' actualizada correctamente.");

        } catch (\Illuminate\Validation\ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first() ?? 'Error de validación.';
            if ($isJson) {
                return response()->json([
                    'success' => false,
                    'error' => $firstError,
                    'errors' => $e->errors(),
                ], 422);
            }
            return redirect()->route('productos.index', ['tab' => 'variantes'])
                ->withErrors($e->validator)
                ->withInput()
                ->with('error', 'Error al actualizar la variante: ' . $firstError);
        } catch (\Throwable $e) {
            if ($isJson) {
                return response()->json([
                    'success' => false,
                    'error' => 'Error en base de datos: ' . $e->getMessage(),
                ], 500);
            }
            return redirect()->route('productos.index', ['tab' => 'variantes'])
                ->withInput()
                ->with('error', 'Error al actualizar la variante: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        SchemaSyncService::ensureUpdatedColumns();

        try {
            $var = VarianteSaltena::findOrFail($id);
            $nombre = $var->nombre;
            $var->delete();

            return redirect()->route('productos.index', ['tab' => 'variantes'])
                ->with('success', "Variante '{$nombre}' eliminada correctamente.");
        } catch (\Throwable $e) {
            return redirect()->route('productos.index', ['tab' => 'variantes'])
                ->with('error', 'Error al eliminar la variante: ' . $e->getMessage());
        }
    }

    public function toggle($id)
    {
        SchemaSyncService::ensureUpdatedColumns();

        try {
            $var = VarianteSaltena::findOrFail($id);
            $var->activo = !$var->activo;
            $var->save();

            $estado = $var->activo ? 'activada' : 'desactivada';
            return redirect()->route('productos.index', ['tab' => 'variantes'])
                ->with('success', "Variante '{$var->nombre}' {$estado} correctamente.");
        } catch (\Throwable $e) {
            return redirect()->route('productos.index', ['tab' => 'variantes'])
                ->with('error', 'Error al cambiar estado de variante: ' . $e->getMessage());
        }
    }

    /**
     * Guarda los componentes (preparaciones e insumos) de una variante,
     * normalizando unidades (ej. g -> kg, ml -> litro) según la unidad base del insumo.
     */
    private function guardarComponentes(int $varianteId, array $componentes): void
    {
        foreach ($componentes as $comp) {
            $tipo = $comp['tipo_componente'] ?? null;
            $insumoId = !empty($comp['insumo_id']) ? (int)$comp['insumo_id'] : null;
            $preparacionId = !empty($comp['preparacion_id']) ? (int)$comp['preparacion_id'] : null;
            $cantidadStr = isset($comp['cantidad_usada']) && $comp['cantidad_usada'] !== ''
                ? str_replace(',', '.', (string)$comp['cantidad_usada'])
                : '0';
            $cantidad = (float)$cantidadStr;

            if ($cantidad <= 0) {
                continue;
            }

            if ($tipo === 'insumo' && $insumoId) {
                $insumo = Insumo::find($insumoId);
                if (!$insumo) {
                    continue;
                }

                $baseUnidad = strtolower(trim($insumo->unidad_medida));
                $unidadIngresada = strtolower(trim($comp['unidad_ingresada'] ?? ''));

                if ($baseUnidad === 'kg' && in_array($unidadIngresada, ['g', 'gr', 'gramos', 'gramo'])) {
                    $cantidad = $cantidad / 1000;
                } elseif ($baseUnidad === 'g' && in_array($unidadIngresada, ['kg', 'kilo', 'kilos'])) {
                    $cantidad = $cantidad * 1000;
                } elseif (in_array($baseUnidad, ['litro', 'l']) && in_array($unidadIngresada, ['ml', 'mililitro', 'mililitros'])) {
                    $cantidad = $cantidad / 1000;
                } elseif ($baseUnidad === 'ml' && in_array($unidadIngresada, ['litro', 'l', 'litros'])) {
                    $cantidad = $cantidad * 1000;
                }

                VarianteReceta::create([
                    'variante_id' => $varianteId,
                    'tipo_componente' => 'insumo',
                    'insumo_id' => $insumoId,
                    'preparacion_id' => null,
                    'cantidad_usada' => $cantidad,
                ]);
            } elseif ($tipo === 'preparacion' && $preparacionId) {
                $prep = Preparacion::find($preparacionId);
                if (!$prep) continue;
                $gramosSolicitados = (float)($comp['gramos_por_tapa'] ?? 45);
                $gramosPorTapa = strtolower($prep->tipo_preparacion ?? 'masa') === 'masa'
                    ? ($gramosSolicitados > 0 ? $gramosSolicitados : 45)
                    : null;
                VarianteReceta::create([
                    'variante_id' => $varianteId,
                    'tipo_componente' => 'preparacion',
                    'insumo_id' => null,
                    'preparacion_id' => $preparacionId,
                    'cantidad_usada' => $cantidad,
                    'gramos_por_tapa' => $gramosPorTapa,
                ]);
            }
        }
    }
}
