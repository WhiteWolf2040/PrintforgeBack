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
        Schema::create('reparto_utilidades', function (Blueprint $table) {
            $table->bigInteger('id_reparto')->primary();
            $table->bigInteger('pedido_id')->index('fk_reparto_pedido');
            $table->decimal('utilidad_total', 10);
            $table->decimal('empresa_monto', 10);
            $table->decimal('dueno_monto', 10);
            $table->decimal('honorarios_monto', 10);
            $table->date('fecha');
            $table->timestamp('created_at')->nullable()->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reparto_utilidades');
    }
};
