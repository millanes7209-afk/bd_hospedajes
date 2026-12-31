<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Horneado extends Model {
    protected $table = 'produccion_horneados';
    protected $fillable = ['fecha','variante_id','cantidad_entrada','cantidad_buenas','cantidad_malas','observaciones'];
    protected $casts = ['fecha'=>'date','cantidad_entrada'=>'integer','cantidad_buenas'=>'integer','cantidad_malas'=>'integer'];
    public function variante() { return $this->belongsTo(VarianteSaltena::class,'variante_id'); }
}
