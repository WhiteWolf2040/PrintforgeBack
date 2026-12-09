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
        Schema::create('pedidos', function (Blueprint $table) {
            $table->bigInteger('id_pedidos')->primary();
            $table->string('folio', 20)->nullable()->unique('folio_unique');
            $table->bigInteger('cotizacion_id')->nullable()->index('fk_pedido_cotizacion');
            $table->bigInteger('cliente_id')->nullable()->index('fk_pedido_cliente');
            $table->string('descripcion')->nullable();
            $table->date('fecha_limite')->nullable();
            $table->boolean('notificado_vencimiento')->default(false);
            $table->enum('estado', ['cotizado', 'anticipo_pagado', 'en_produccion', 'entregado', 'cancelado'])->default('cotizado');
            $table->decimal('monto_total', 10)->default(0);
            $table->bigInteger('creado_por')->nullable()->index('fk_pedido_user');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};
