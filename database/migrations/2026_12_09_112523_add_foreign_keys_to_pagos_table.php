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
        Schema::table('pagos', function (Blueprint $table) {
            $table->foreign(['pedido_id'], 'fk_pago_pedido')->references(['id_pedidos'])->on('pedidos')->onUpdate('no action')->onDelete('cascade');
            $table->foreign(['registrado_por'], 'fk_pago_user')->references(['id_usuario'])->on('usuario')->onUpdate('no action')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropForeign('fk_pago_pedido');
            $table->dropForeign('fk_pago_user');
        });
    }
};
