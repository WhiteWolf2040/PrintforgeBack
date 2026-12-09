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
        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->foreign(['cliente_id'], 'fk_cotizacion_cliente')->references(['id_cliente'])->on('clientes')->onUpdate('no action')->onDelete('set null');
            $table->foreign(['material_id'], 'fk_cotizacion_material')->references(['id_materiales'])->on('materiales')->onUpdate('no action')->onDelete('set null');
            $table->foreign(['creado_por'], 'fk_cotizacion_user')->references(['id_usuario'])->on('usuario')->onUpdate('no action')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->dropForeign('fk_cotizacion_cliente');
            $table->dropForeign('fk_cotizacion_material');
            $table->dropForeign('fk_cotizacion_user');
        });
    }
};
