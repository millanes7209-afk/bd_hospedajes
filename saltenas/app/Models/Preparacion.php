<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Preparacion extends Model
{
    use HasFactory;

    protected $table = 'preparaciones';

    protected $fillable = [
        'nombre',
        'rinde_cantidad',
        'stock',
        'tipo',
    ];

    protected $casts = [
        'rinde_cantidad' => 'decimal:2',
        'stock' => 'decimal:3',
    ];

    // Mantiene compatibilidad mientras la base conserva los nombres anteriores.
    public function getTipoAttribute($value): string
    {
        $tipoAnterior = $this->attributes['tipo_preparacion'] ?? null;
        return (string) (($tipoAnterior !== null && $tipoAnterior !== '') ? $tipoAnterior : ($value ?: 'masa'));
    }

    public function setTipoAttribute($value): void
    {
        $this->attributes['tipo'] = $value;
        if (Schema::hasColumn($this->getTable(), 'tipo_preparacion')) {
            $this->attributes['tipo_preparacion'] = $value;
        }
    }

    public function getStockAttribute($value): float
    {
        $stockAnterior = $this->attributes['stock_actual'] ?? null;
        return (float) (($stockAnterior !== null) ? $stockAnterior : ($value ?? 0));
    }

    public function setStockAttribute($value): void
    {
        $this->attributes['stock'] = $value;
        if (Schema::hasColumn($this->getTable(), 'stock_actual')) {
            $this->attributes['stock_actual'] = $value;
        }
    }

    public function producciones()
    {
        return $this->hasMany(ProduccionTanda::class, 'preparacion_id');
    }

    public function tapasStock()
    {
        return $this->hasMany(PreparacionTapaStock::class, 'preparacion_id');
    }

    public function receta()
    {
        return $this->hasMany(PreparacionReceta::class, 'preparacion_id');
    }

    /**
     * Costo total del lote completo (ajustado por rendimiento útil / merma de cada insumo y montos fijos en Bs.)
     */
    public function costoTotalLote($fecha = null): float
    {
        $costoTotal = 0;

        foreach ($this->receta as $item) {
            if ($item->insumo) {
                $costoTotal += $item->costoLoteItem($fecha);
            }
        }

        return (float)$costoTotal;
    }

    /**
     * Costo unitario por salteña / porción (costo del lote / rinde_cantidad)
     */
    public function costoEnFecha($fecha = null): float
    {
        $rinde = (float)$this->rinde_cantidad;
        if ($rinde <= 0) {
            return 0.00;
        }

        return (float)($this->costoTotalLote($fecha) / $rinde);
    }

    /**
     * Atributo conveniente para obtener el costo unitario actual
     */
    public function getCostoUnitarioAttribute(): float
    {
        return $this->costoEnFecha();
    }

    /**
     * Desglose detallado de los insumos y costos que componen la preparación
     */
    public function desgloseCostos($fecha = null): array
    {
        $totalLote = $this->costoTotalLote($fecha);
        $rinde = (float)$this->rinde_cantidad > 0 ? (float)$this->rinde_cantidad : 1;
        $desglose = [];

        foreach ($this->receta as $item) {
            if (!$item->insumo) continue;
            $esMontoBs = $item->esPorMontoBs();
            $precioUnitBruto = (float)$item->insumo->precioEnFecha($fecha);
            $precioUnitNeto = $item->insumo->precioNetoEnFecha($fecha);
            $cantNeta = $item->cantidadNetaEquivalente($fecha);
            $cantBruta = $item->cantidadBrutaDescontar($fecha);
            $subtotalLote = $item->costoLoteItem($fecha);
            $costoPorSaltena = $subtotalLote / $rinde;
            $porcentaje = $totalLote > 0 ? ($subtotalLote / $totalLote) * 100 : 0;

            $desglose[] = [
                'insumo_id' => $item->insumo->id,
                'nombre' => $item->insumo->nombre,
                'unidad' => $item->insumo->unidad_medida,
                'rendimiento_porcentaje' => (float)($item->insumo->rendimiento_porcentaje ?? 100),
                'modo_calculo' => $esMontoBs ? 'monto_bs' : 'cantidad',
                'monto_fijo_bs' => $esMontoBs ? (float)($item->monto_fijo_bs ?? 0) : null,
                'cantidad_ingresada' => $item->cantidad_ingresada !== null ? (float)$item->cantidad_ingresada : null,
                'unidad_ingresada' => $item->unidad_ingresada,
                'cantidad_lote' => $cantNeta,
                'cantidad_bruta' => round($cantBruta, 6),
                'sin_precio' => !$esMontoBs && $precioUnitBruto <= 0,
                'precio_compra' => (float)$precioUnitNeto,
                'subtotal_lote' => (float)$subtotalLote,
                'costo_por_saltena' => (float)$costoPorSaltena,
                'porcentaje_lote' => round($porcentaje, 1),
            ];
        }

        return $desglose;
    }
}
