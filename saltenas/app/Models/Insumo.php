<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Insumo extends Model
{
    use HasFactory;

    protected $table = 'insumos';

    protected $fillable = [
        'nombre',
        'unidad_medida',
        'stock_actual',
        'stock_minimo',
        'rendimiento_porcentaje',
    ];

    protected $casts = [
        'stock_actual' => 'decimal:6',
        'stock_minimo' => 'decimal:6',
        'rendimiento_porcentaje' => 'decimal:2',
    ];

    public function unidades()
    {
        return $this->hasMany(InsumoUnidad::class, 'insumo_id')->orderBy('tipo')->orderBy('factor_base');
    }

    /**
     * Convierte una cantidad ingresada en cualquier unidad estándar compatible
     * o en una presentación personalizada del insumo (ej. cajita, sobre, paquete, cucharilla)
     * hacia la unidad base del almacén.
     */
    public function convertirAUnidadBase(float $cantidad, ?string $unidadIngresada): float
    {
        $ing = InsumoUnidad::normalizarNombre((string)$unidadIngresada);
        $base = InsumoUnidad::normalizarNombre((string)$this->unidad_medida);

        if ($ing === '' || $ing === $base) {
            return $cantidad;
        }

        // 1. Buscar primero en las presentaciones personalizadas de ESTE insumo
        $unidadesPersonalizadas = $this->relationLoaded('unidades') ? $this->unidades : $this->unidades()->get();
        foreach ($unidadesPersonalizadas as $u) {
            if (InsumoUnidad::normalizarNombre((string)$u->nombre) === $ing) {
                return $cantidad * (float)$u->factor_base;
            }
        }

        // 2. Conversiones estándar de peso, volumen y conteo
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

    /**
     * Formatea una cantidad de stock sin ceros innecesarios ni perder precisión en especias.
     */
    public function formatStock(float $valor = null): string
    {
        $n = $valor ?? (float)$this->stock_actual;
        if (abs($n) < 0.000001) {
            return '0';
        }
        $dec = abs($n) < 0.1 ? 6 : 3;
        return rtrim(rtrim(number_format($n, $dec, '.', ''), '0'), '.');
    }

    /**
     * Factor de rendimiento útil (0.01 a 1.00). Ej. 83.33% -> 0.8333
     */
    public function getFactorRendimientoAttribute(): float
    {
        $rend = (float)($this->rendimiento_porcentaje ?? 100);
        if ($rend <= 0 || $rend > 100) {
            return 1.0;
        }
        return $rend / 100.0;
    }

    /**
     * Convierte una cantidad limpia/pelada (peso neto usado en receta)
     * al peso bruto equivalente que realmente se consume del almacén.
     */
    public function cantidadBruta(float $cantidadNeta): float
    {
        return $cantidadNeta / $this->factor_rendimiento;
    }

    /**
     * Costo unitario real del insumo ya limpio/pelado (ajustado por merma).
     */
    public function precioNetoEnFecha($fecha = null): float
    {
        $precioBruto = (float)$this->precioEnFecha($fecha);
        if ($precioBruto <= 0) {
            return 0.0;
        }
        return $precioBruto / $this->factor_rendimiento;
    }

    public function getPrecioNetoAttribute(): float
    {
        return $this->precioNetoEnFecha();
    }

    public function preciosHistorial()
    {
        return $this->hasMany(InsumoPrecioHistorial::class, 'insumo_id')
            ->orderBy('vigente_desde', 'desc')
            ->orderBy('id', 'desc');
    }

    public function precioEnFecha($fecha = null)
    {
        if (empty($fecha)) {
            return $this->ultimo_precio;
        }

        if ($this->relationLoaded('preciosHistorial')) {
            $registro = $this->preciosHistorial
                ->where('vigente_desde', '<=', $fecha)
                ->first();
        } else {
            $registro = $this->preciosHistorial()
                ->where('vigente_desde', '<=', $fecha)
                ->first();
        }

        return $registro ? (float)$registro->precio : $this->ultimo_precio;
    }

    public function getUltimoPrecioAttribute(): float
    {
        if ($this->relationLoaded('preciosHistorial')) {
            $ultimo = $this->preciosHistorial->first();
        } else {
            $ultimo = $this->preciosHistorial()->first();
        }

        return $ultimo ? (float)$ultimo->precio : 0.00;
    }

    /**
     * Calcula el costo de una cantidad determinada según la unidad usada,
     * convirtiendo automáticamente entre gramos y kilos, ml y litros, etc.
     */
    public function calcularCostoPorCantidad($cantidad, $unidadUsada = null, $fecha = null): float
    {
        $precioUnitario = $fecha ? $this->precioEnFecha($fecha) : $this->ultimo_precio;
        $cant = (float)$cantidad;
        if ($precioUnitario <= 0 || $cant <= 0) {
            return 0.00;
        }

        $baseUnidad = strtolower(trim($this->unidad_medida));
        $usada = $unidadUsada ? strtolower(trim($unidadUsada)) : $baseUnidad;

        if ($baseUnidad === $usada) {
            return (float)($cant * $precioUnitario);
        }

        // Peso: si está en kg y se usa en gramos
        if ($baseUnidad === 'kg') {
            if (in_array($usada, ['g', 'gr', 'gramo', 'gramos'])) {
                return (float)(($cant / 1000) * $precioUnitario);
            }
            if (in_array($usada, ['libra', 'lb'])) {
                return (float)(($cant * 0.5) * $precioUnitario);
            }
        } elseif (in_array($baseUnidad, ['g', 'gr', 'gramo', 'gramos'])) {
            if (in_array($usada, ['kg', 'kilo', 'kilos'])) {
                return (float)(($cant * 1000) * $precioUnitario);
            }
        }

        // Volumen: si está en litro y se usa en ml
        if (in_array($baseUnidad, ['litro', 'l'])) {
            if (in_array($usada, ['ml', 'mililitro', 'mililitros'])) {
                return (float)(($cant / 1000) * $precioUnitario);
            }
        } elseif (in_array($baseUnidad, ['ml', 'mililitro'])) {
            if (in_array($usada, ['litro', 'l'])) {
                return (float)(($cant * 1000) * $precioUnitario);
            }
        }

        // Cantidad: si está en docena y se usa en unidad
        if ($baseUnidad === 'docena') {
            if (in_array($usada, ['unidad', 'u', 'unidades'])) {
                return (float)(($cant / 12) * $precioUnitario);
            }
        } elseif (in_array($baseUnidad, ['unidad', 'u', 'unidades'])) {
            if ($usada === 'docena') {
                return (float)(($cant * 12) * $precioUnitario);
            }
        }

        return (float)($cant * $precioUnitario);
    }
}
