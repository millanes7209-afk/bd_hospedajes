<?php

namespace App\Http\Controllers;

use App\Models\Promocion;
use App\Services\SchemaSyncService;
use Illuminate\Http\Request;

class PromocionController extends Controller
{
    public function index()
    {
        return redirect()->route('productos.index', ['tab' => 'promos']);
    }

    public function store(Request $request)
    {
        SchemaSyncService::ensureUpdatedColumns();

        if ($request->has('precio_paquete')) {
            $request->merge(['precio_paquete' => str_replace(',', '.', (string)$request->precio_paquete)]);
        }

        $request->validate([
            'variante_id' => 'required|exists:variantes_saltena,id',
            'nombre' => 'required|string|max:255',
            'unidades_por_paquete' => 'required|integer|min:2',
            'precio_paquete' => 'required|numeric|min:0.01',
        ]);

        Promocion::create([
            'variante_id' => $request->variante_id,
            'nombre' => trim($request->nombre),
            'unidades_por_paquete' => (int)$request->unidades_por_paquete,
            'precio_paquete' => (float)$request->precio_paquete,
            'activo' => true,
        ]);

        return redirect()->route('productos.index', ['tab' => 'promos'])
            ->with('success', 'Promoción registrada correctamente.');
    }

    public function update(Request $request, $id)
    {
        SchemaSyncService::ensureUpdatedColumns();

        if ($request->has('precio_paquete')) {
            $request->merge(['precio_paquete' => str_replace(',', '.', (string)$request->precio_paquete)]);
        }

        $request->validate([
            'variante_id' => 'required|exists:variantes_saltena,id',
            'nombre' => 'required|string|max:255',
            'unidades_por_paquete' => 'required|integer|min:2',
            'precio_paquete' => 'required|numeric|min:0.01',
        ]);

        $promo = Promocion::findOrFail($id);
        $promo->update([
            'variante_id' => $request->variante_id,
            'nombre' => trim($request->nombre),
            'unidades_por_paquete' => (int)$request->unidades_por_paquete,
            'precio_paquete' => (float)$request->precio_paquete,
        ]);

        return redirect()->route('productos.index', ['tab' => 'promos'])
            ->with('success', "Promoción '{$promo->nombre}' actualizada correctamente.");
    }

    public function toggle($id)
    {
        SchemaSyncService::ensureUpdatedColumns();

        $promo = Promocion::findOrFail($id);
        $promo->activo = !$promo->activo;
        $promo->save();

        $estado = $promo->activo ? 'activada' : 'desactivada';
        return redirect()->route('productos.index', ['tab' => 'promos'])
            ->with('success', "Promoción '{$promo->nombre}' {$estado} correctamente.");
    }

    public function destroy($id)
    {
        SchemaSyncService::ensureUpdatedColumns();

        $promo = Promocion::findOrFail($id);
        $nombre = $promo->nombre;
        $promo->delete();

        return redirect()->route('productos.index', ['tab' => 'promos'])
            ->with('success', "Promoción '{$nombre}' eliminada correctamente.");
    }
}
