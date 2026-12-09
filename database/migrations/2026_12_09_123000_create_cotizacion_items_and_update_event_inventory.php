<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cotizacion_items', function (Blueprint $table) {
            $table->bigIncrements('id_cotizacion_item');
            $table->bigInteger('cotizacion_id');
            $table->string('descripcion', 255);
            $table->integer('cantidad');
            $table->decimal('precio_unitario', 12, 2);
            $table->decimal('total', 12, 2);
            $table->decimal('costo_total', 12, 2);
            $table->decimal('precio_subtotal', 12, 2);
            $table->decimal('iva_monto', 12, 2);
            $table->decimal('retencion_isr_monto', 12, 2)->default(0);
            $table->decimal('utilidad', 12, 2);
            $table->timestamps();

            $table->foreign('cotizacion_id')
                ->references('id_cotizaciones')
                ->on('cotizaciones')
                ->cascadeOnDelete();
        });

        Schema::table('evento_inventario', function (Blueprint $table) {
            $table->string('producto_nombre', 255)->nullable()->after('cotizacion_id');
            $table->bigInteger('cotizacion_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('evento_inventario', function (Blueprint $table) {
            $table->dropColumn('producto_nombre');
            $table->bigInteger('cotizacion_id')->nullable(false)->change();
        });

        Schema::dropIfExists('cotizacion_items');
    }
};
