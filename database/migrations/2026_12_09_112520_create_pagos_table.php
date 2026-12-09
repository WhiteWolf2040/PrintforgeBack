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
        Schema::create('pagos', function (Blueprint $table) {
            $table->bigInteger('id_pagos')->primary();
            $table->bigInteger('pedido_id')->index('fk_pago_pedido');
            $table->enum('tipo', ['anticipo', 'pago_final', 'pago_parcial']);
            $table->decimal('monto', 10);
            $table->date('fecha');
            $table->enum('metodo_pago', ['efectivo', 'transferencia', 'tarjeta', 'otro'])->default('efectivo');
            $table->string('notas')->nullable();
            $table->bigInteger('registrado_por')->nullable()->index('fk_pago_user');
            $table->timestamp('created_at')->nullable()->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};
