<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PreparacionTapaStock extends Model {
    protected $table = 'preparacion_tapa_stock';
    protected $fillable = ['preparacion_id', 'gramaje_id', 'stock'];
    protected $casts = ['stock' => 'decimal:3'];
    public function preparacion() { return $this->belongsTo(Preparacion::class, 'preparacion_id'); }
    public function gramaje() { return $this->belongsTo(TapaGramaje::class, 'gramaje_id'); }
}
