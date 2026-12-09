<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('gastos', function (Blueprint $table) {
            $table->bigInteger('id_gastos')->primary();
            $table->enum('categoria', ['material', 'luz', 'mantenimiento', 'herramientas', 'publicidad', 'otro']);
            $table->string('descripcion');
            $table->decimal('monto', 10);
            $table->date('fecha');
            $table->bigInteger('registrado_por')->nullable()->index('fk_gasto_user');
            $table->timestamp('created_at')->nullable()->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gastos');
    }
};
