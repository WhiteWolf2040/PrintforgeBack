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
        Schema::table('reparto_utilidades', function (Blueprint $table) {
            $table->foreign(['pedido_id'], 'fk_reparto_pedido')->references(['id_pedidos'])->on('pedidos')->onUpdate('no action')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reparto_utilidades', function (Blueprint $table) {
            $table->dropForeign('fk_reparto_pedido');
        });
    }
};
