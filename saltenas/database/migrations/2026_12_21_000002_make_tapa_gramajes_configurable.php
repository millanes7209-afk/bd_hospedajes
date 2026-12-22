<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('gramajes_tapa')) Schema::create('gramajes_tapa', function (Blueprint $table) {
            $table->id(); $table->decimal('gramos', 6, 2)->unique(); $table->boolean('activo')->default(true); $table->timestamps();
        });
        if (!Schema::hasTable('preparacion_tapa_stock')) Schema::create('preparacion_tapa_stock', function (Blueprint $table) {
            $table->id(); $table->foreignId('preparacion_id')->constrained('preparaciones')->cascadeOnDelete();
            $table->foreignId('gramaje_id')->constrained('gramajes_tapa'); $table->decimal('stock', 12, 3)->default(0); $table->timestamps();
            $table->unique(['preparacion_id','gramaje_id']);
        });
        if (!Schema::hasTable('produccion_tanda_tapas')) Schema::create('produccion_tanda_tapas', function (Blueprint $table) {
            $table->id(); $table->foreignId('produccion_tanda_id')->constrained('produccion_tandas')->cascadeOnDelete();
            $table->foreignId('gramaje_id')->constrained('gramajes_tapa'); $table->decimal('cantidad', 12, 3)->default(0); $table->timestamps();
            $table->unique(['produccion_tanda_id','gramaje_id']);
        });
        foreach ([38,45] as $g) DB::table('gramajes_tapa')->insertOrIgnore(['gramos'=>$g,'activo'=>1,'created_at'=>now(),'updated_at'=>now()]);
        $ids = DB::table('gramajes_tapa')->get(['id','gramos'])->mapWithKeys(fn($row) => [(int)round((float)$row->gramos) => $row->id]);
        if (Schema::hasColumn('preparaciones','stock_tapas_38')) {
            foreach (DB::table('preparaciones')->get(['id','stock_tapas_38','stock_tapas_45']) as $prep) {
                foreach ([38=>'stock_tapas_38',45=>'stock_tapas_45'] as $g=>$col) DB::table('preparacion_tapa_stock')->insertOrIgnore(['preparacion_id'=>$prep->id,'gramaje_id'=>$ids[$g],'stock'=>$prep->{$col} ?? 0,'created_at'=>now(),'updated_at'=>now()]);
            }
        }
        if (Schema::hasColumn('produccion_tandas','cantidad_tapas_38')) {
            foreach (DB::table('produccion_tandas')->get(['id','cantidad_tapas_38','cantidad_tapas_45']) as $tanda) {
                foreach ([38=>'cantidad_tapas_38',45=>'cantidad_tapas_45'] as $g=>$col) if ((float)($tanda->{$col} ?? 0)>0) DB::table('produccion_tanda_tapas')->insertOrIgnore(['produccion_tanda_id'=>$tanda->id,'gramaje_id'=>$ids[$g],'cantidad'=>$tanda->{$col},'created_at'=>now(),'updated_at'=>now()]);
            }
        }
    }
    public function down(): void { Schema::dropIfExists('produccion_tanda_tapas'); Schema::dropIfExists('preparacion_tapa_stock'); Schema::dropIfExists('gramajes_tapa'); }
};
