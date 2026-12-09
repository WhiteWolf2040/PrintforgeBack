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
        Schema::table('evento_inventario', function (Blueprint $table) {
            $table->foreign(['cotizacion_id'])->references(['id_cotizaciones'])->on('cotizaciones')->onUpdate('no action')->onDelete('restrict');
            $table->foreign(['evento_id'])->references(['id_eventos'])->on('eventos')->onUpdate('no action')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evento_inventario', function (Blueprint $table) {
            $table->dropForeign('evento_inventario_cotizacion_id_foreign');
            $table->dropForeign('evento_inventario_evento_id_foreign');
        });
    }
};
