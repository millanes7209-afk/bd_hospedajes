<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (Schema::hasTable('variantes_saltena') && !Schema::hasColumn('variantes_saltena','stock_listas')) {
            Schema::table('variantes_saltena', function (Blueprint $table) { $table->decimal('stock_listas',10,2)->default(0)->after('stock_armadas'); });
        }
        if (!Schema::hasTable('produccion_horneados')) Schema::create('produccion_horneados', function (Blueprint $table) {
            $table->id(); $table->date('fecha'); $table->foreignId('variante_id')->constrained('variantes_saltena')->cascadeOnDelete();
            $table->unsignedInteger('cantidad_entrada'); $table->unsignedInteger('cantidad_buenas')->default(0);
            $table->unsignedInteger('cantidad_malas')->default(0); $table->unsignedInteger('cantidad_regresadas_crudas')->default(0);
            $table->string('observaciones',500)->nullable(); $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('produccion_horneados');
        if (Schema::hasColumn('variantes_saltena','stock_listas')) Schema::table('variantes_saltena',function(Blueprint $table){$table->dropColumn('stock_listas');});
    }
};
