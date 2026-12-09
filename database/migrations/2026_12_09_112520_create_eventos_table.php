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
        Schema::create('eventos', function (Blueprint $table) {
            $table->bigIncrements('id_eventos');
            $table->string('nombre', 150);
            $table->date('fecha');
            $table->string('ubicacion')->nullable();
            $table->text('descripcion')->nullable();
            $table->string('estado', 20)->default('planeado');
            $table->bigInteger('creado_por')->nullable();
            $table->timestamps();

            $table->index(['fecha', 'estado']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eventos');
    }
};
