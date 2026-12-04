<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VariantePrecioHistorial extends Model
{
    use HasFactory;

    protected $table = 'variante_precios_historial';

    protected $fillable = [
        'variante_id',
        'precio_anterior',
        'precio_nuevo',
        'user_id',
        'motivo',
    ];

    protected $casts = [
        'precio_anterior' => 'decimal:2',
        'precio_nuevo' => 'decimal:2',
    ];

    public function variante()
    {
        return $this->belongsTo(VarianteSaltena::class, 'variante_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
