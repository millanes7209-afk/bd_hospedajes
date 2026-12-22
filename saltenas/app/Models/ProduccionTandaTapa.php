<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ProduccionTandaTapa extends Model {
    protected $table = 'produccion_tanda_tapas';
    protected $fillable = ['produccion_tanda_id', 'gramaje_id', 'cantidad'];
    protected $casts = ['cantidad' => 'decimal:3'];
    public function tanda() { return $this->belongsTo(ProduccionTanda::class, 'produccion_tanda_id'); }
    public function gramaje() { return $this->belongsTo(TapaGramaje::class, 'gramaje_id'); }
}
