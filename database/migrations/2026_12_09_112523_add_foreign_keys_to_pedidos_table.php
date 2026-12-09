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
        Schema::table('pedidos', function (Blueprint $table) {
            $table->foreign(['cliente_id'], 'fk_pedido_cliente')->references(['id_cliente'])->on('clientes')->onUpdate('no action')->onDelete('set null');
            $table->foreign(['cotizacion_id'], 'fk_pedido_cotizacion')->references(['id_cotizaciones'])->on('cotizaciones')->onUpdate('no action')->onDelete('set null');
            $table->foreign(['creado_por'], 'fk_pedido_user')->references(['id_usuario'])->on('usuario')->onUpdate('no action')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropForeign('fk_pedido_cliente');
            $table->dropForeign('fk_pedido_cotizacion');
            $table->dropForeign('fk_pedido_user');
        });
    }
};
