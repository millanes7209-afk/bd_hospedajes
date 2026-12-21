<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InsumoMovimiento extends Model
{
    use HasFactory;

    protected $table = 'insumo_movimientos';

    protected $fillable = [
        'fecha',
        'insumo_id',
        'insumo_destino_id',
        'tipo',
        'cantidad',
        'cantidad_destino',
        'costo_estimado',
        'observacion',
        'user_id',
    ];

    protected $casts = [
        'fecha' => 'date',
        'cantidad' => 'decimal:6',
        'cantidad_destino' => 'decimal:6',
        'costo_estimado' => 'decimal:2',
    ];

    public function insumo()
    {
        return $this->belongsTo(Insumo::class, 'insumo_id');
    }

    public function insumoDestino()
    {
        return $this->belongsTo(Insumo::class, 'insumo_destino_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
