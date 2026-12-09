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
        Schema::create('evento_inventario', function (Blueprint $table) {
            $table->bigIncrements('id_evento_inventario');
            $table->bigInteger('evento_id');
            $table->bigInteger('cotizacion_id');
            $table->integer('cantidad_preparada');
            $table->integer('cantidad_vendida')->default(0);
            $table->decimal('costo_unitario', 12);
            $table->decimal('precio_unitario', 12);
            $table->timestamps();

            $table->unique(['evento_id', 'cotizacion_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evento_inventario');
    }
};
