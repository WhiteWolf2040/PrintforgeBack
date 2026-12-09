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
        Schema::create('materiales', function (Blueprint $table) {
            $table->bigInteger('id_materiales')->primary();
            $table->string('nombre', 100);
            $table->enum('tipo', ['PLA', 'PLA+', 'PETG', 'ABS', 'TPU', 'Resina', 'Otro'])->default('PLA');
            $table->string('color', 50)->default('Sin especificar');
            $table->decimal('costo_por_gramo', 10, 4)->default(0.5);
            $table->decimal('stock_gramos', 10)->default(0);
            $table->decimal('peso_rollo_gramos', 10)->default(1000);
            $table->boolean('activo')->default(true);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent();

            $table->unique(['tipo', 'color'], 'tipo_color_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('materiales');
    }
};
