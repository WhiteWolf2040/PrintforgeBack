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
        Schema::create('cotizaciones', function (Blueprint $table) {
            $table->bigInteger('id_cotizaciones')->primary();
            $table->bigInteger('cliente_id')->nullable()->index('fk_cotizacion_cliente');
            $table->bigInteger('material_id')->nullable()->index('fk_cotizacion_material');
            $table->string('descripcion')->nullable();
            $table->enum('tipo', ['grande', 'pequeno'])->default('pequeno');
            $table->decimal('filamento_gramos', 10)->default(0);
            $table->decimal('filamento_costo_gramo', 10, 4)->default(0.5);
            $table->decimal('horas_luz', 10)->default(0);
            $table->decimal('luz_costo_hora', 10)->default(3);
            $table->decimal('desgaste_monto', 10)->default(0);
            $table->decimal('tiempo_diseno_monto', 10)->default(0);
            $table->decimal('argollas_cantidad', 10)->default(0);
            $table->decimal('argollas_costo_unitario', 10)->default(1.47);
            $table->decimal('nfc_cantidad', 10)->default(0);
            $table->decimal('nfc_costo_unitario', 10)->default(2.59);
            $table->decimal('pintura_cantidad', 10)->default(0);
            $table->decimal('pintura_costo_unitario', 10)->default(0.3);
            $table->decimal('margen_ganancia', 10)->default(2.3);
            $table->decimal('reparto_empresa_pct', 5)->default(0.3);
            $table->decimal('reparto_dueno_pct', 5)->default(0.3);
            $table->decimal('reparto_honorarios_pct', 5)->default(0.4);
            $table->decimal('costo_total', 10)->default(0);
            $table->decimal('precio_venta', 10)->default(0);
            $table->decimal('utilidad', 10)->default(0);
            $table->enum('tipo_precio', ['venta', 'sugerido', 'personalizado'])->default('venta');
            $table->decimal('precio_personalizado', 10)->nullable();
            $table->decimal('precio_final', 10)->nullable();
            $table->string('tipo_filamento', 50)->nullable();
            $table->string('color_filamento', 50)->nullable();
            $table->integer('piezas_cantidad')->nullable();
            $table->decimal('descuento_mayoreo_pct', 5)->default(0);
            $table->decimal('precio_con_descuento', 12)->nullable();
            $table->decimal('precio_por_pieza', 12)->nullable();
            $table->decimal('reparto_empresa_monto', 10)->default(0);
            $table->decimal('reparto_dueno_monto', 10)->default(0);
            $table->decimal('reparto_honorarios_monto', 10)->default(0);
            $table->bigInteger('creado_por')->nullable()->index('fk_cotizacion_user');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent();
            $table->decimal('modelo_3d_monto', 12)->default(0);
            $table->integer('switches_cantidad')->default(0);
            $table->decimal('switches_costo_unitario', 12)->default(0);
            $table->decimal('precio_subtotal', 12)->default(0);
            $table->decimal('iva_porcentaje', 5)->default(0);
            $table->decimal('iva_monto', 12)->default(0);
            $table->decimal('retencion_isr_porcentaje', 5)->default(0);
            $table->decimal('retencion_isr_monto', 12)->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cotizaciones');
    }
};
