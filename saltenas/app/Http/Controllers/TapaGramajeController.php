<?php
namespace App\Http\Controllers;
use App\Models\TapaGramaje;
use App\Services\SchemaSyncService;
use Illuminate\Http\Request;
class TapaGramajeController extends Controller {
    public function store(Request $request) {
        SchemaSyncService::ensureUpdatedColumns();
        $request->merge(['gramos' => str_replace(',', '.', (string)$request->input('gramos'))]);
        $request->validate(['gramos'=>'required|numeric|min:1|max:200']);
        TapaGramaje::firstOrCreate(['gramos'=>round((float)$request->gramos,2)], ['activo'=>true]);
        return redirect()->route('produccion.index', ['tab'=>'tandas'])->with('success', 'Gramaje de tapa agregado. Ya aparece en recetas, producci?n y stock.');
    }
}
