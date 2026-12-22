<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class TapaGramaje extends Model {
    protected $table = 'gramajes_tapa';
    protected $fillable = ['gramos', 'activo'];
    protected $casts = ['gramos' => 'decimal:2', 'activo' => 'boolean'];
    public function stocks() { return $this->hasMany(PreparacionTapaStock::class, 'gramaje_id'); }
}
