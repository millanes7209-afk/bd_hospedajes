<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InsumoUnidad extends Model
{
    use HasFactory;

    protected $table = 'insumo_unidades';

    protected $fillable = [
        'insumo_id',
        'nombre',
        'tipo',
        'factor_base',
        'nota',
    ];

    protected $casts = [
        'factor_base' => 'decimal:6',
    ];

    public function insumo()
    {
        return $this->belongsTo(Insumo::class, 'insumo_id');
    }

    /**
     * Normaliza nombres de unidades en español (minúsculas, sin tildes, singular básico)
     * para evitar fallos entre "cajita" y "cajitas", "sobre" y "sobres", etc.
     */
    public static function normalizarNombre(string $nombre): string
    {
        $s = mb_strtolower(trim($nombre));
        $s = strtr($s, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u',
        ]);
        $s = preg_replace('/\s+/', ' ', $s);

        return match ($s) {
            'kilo', 'kilos', 'kilogramo', 'kilogramos' => 'kg',
            'gr', 'gramo', 'gramos' => 'g',
            'libras', 'lb', 'lbs' => 'libra',
            'cuartillas', 'ctll' => 'cuartilla',
            'arrobas', 'arr' => 'arroba',
            'quintales', 'qq' => 'quintal',
            'litros', 'lt', 'lts', 'l' => 'litro',
            'mililitro', 'mililitros' => 'ml',
            'unidades', 'und', 'u' => 'unidad',
            'docenas', 'doc' => 'docena',
            'maples', 'mpl' => 'maple',
            'cajitas' => 'cajita',
            'cajas' => 'caja',
            'calditos' => 'caldito',
            'sobres' => 'sobre',
            'paquetes', 'paq' => 'paquete',
            'bolsas' => 'bolsa',
            'latas' => 'lata',
            'cucharillas', 'cdita', 'cditas' => 'cucharilla',
            'cucharas', 'cda', 'cdas' => 'cuchara',
            'tazas' => 'taza',
            'frascos' => 'frasco',
            'botellas' => 'botella',
            'bs', 'bs.', 'boliviano', 'bolivianos' => 'bs',
            default => $s,
        };
    }
}
