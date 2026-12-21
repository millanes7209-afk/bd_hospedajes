<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PreparacionReceta extends Model
{
    use HasFactory;

    protected $table = 'preparacion_receta';

    protected $fillable = [
        'preparacion_id',
        'insumo_id',
        'cantidad_usada',
        'cantidad_ingresada',
        'unidad_ingresada',
        'modo_calculo',
        'monto_fijo_bs',
    ];

    protected $casts = [
        'cantidad_usada' => 'decimal:6',
        'cantidad_ingresada' => 'decimal:4',
        'monto_fijo_bs' => 'decimal:4',
    ];

    public function preparacion()
    {
        return $this->belongsTo(Preparacion::class, 'preparacion_id');
    }

    public function insumo()
    {
        return $this->belongsTo(Insumo::class, 'insumo_id');
    }

    public function esPorMontoBs(): bool
    {
        return ($this->modo_calculo ?? 'cantidad') === 'monto_bs';
    }

    /**
     * Costo total que aporta este ingrediente al lote de la preparación.
     * Si se configuró por monto fijo en Bs. (ej. Orégano = 1 Bs), retorna ese monto exacto.
     */
    public function costoLoteItem($fecha = null): float
    {
        if (!$this->insumo) {
            return 0.0;
        }

        if ($this->esPorMontoBs()) {
            return (float)($this->monto_fijo_bs ?? 0);
        }

        $precioNeto = $this->insumo->precioNetoEnFecha($fecha);
        return (float)$this->cantidad_usada * $precioNeto;
    }

    /**
     * Cantidad en unidad base que realmente se descuenta del almacén (incluyendo merma si aplica).
     * En modo monto_bs: convierte Bs ÷ precio_bruto para descontar el equivalente aproximado;
     * si aún no hay precio cargado, devuelve 0 para no alterar el stock en vano.
     */
    public function cantidadBrutaDescontar($fecha = null): float
    {
        if (!$this->insumo) {
            return 0.0;
        }

        if ($this->esPorMontoBs()) {
            $monto = (float)($this->monto_fijo_bs ?? 0);
            $precioBruto = (float)$this->insumo->precioEnFecha($fecha);
            if ($monto <= 0 || $precioBruto <= 0) {
                return 0.0;
            }
            return $monto / $precioBruto;
        }

        return $this->insumo->cantidadBruta((float)$this->cantidad_usada);
    }

    /**
     * Cantidad neta (limpia) equivalente en unidad base para mostrar en desglose.
     */
    public function cantidadNetaEquivalente($fecha = null): float
    {
        if (!$this->insumo) {
            return 0.0;
        }

        if ($this->esPorMontoBs()) {
            return $this->cantidadBrutaDescontar($fecha) * $this->insumo->factor_rendimiento;
        }

        return (float)$this->cantidad_usada;
    }
}
