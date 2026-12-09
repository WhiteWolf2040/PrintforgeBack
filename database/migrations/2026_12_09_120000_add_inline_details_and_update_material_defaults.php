<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->string('cliente_nombre', 150)->nullable();
            $table->string('cliente_telefono', 30)->nullable();
            $table->string('cliente_email', 150)->nullable();
            $table->string('cliente_notas', 500)->nullable();
            $table->decimal('filamento_costo_gramo', 10, 4)->default(0.5)->change();
        });

        Schema::table('materiales', function (Blueprint $table) {
            $table->decimal('costo_por_gramo', 10, 4)->default(0.5)->change();
        });

        DB::table('cotizaciones')->update([
            'precio_subtotal' => DB::raw('COALESCE(NULLIF(precio_con_descuento, 0), NULLIF(precio_final, 0), precio_venta, 0)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->dropColumn([
                'cliente_nombre',
                'cliente_telefono',
                'cliente_email',
                'cliente_notas',
            ]);
            $table->decimal('filamento_costo_gramo', 10, 4)->default(0.4)->change();
        });

        Schema::table('materiales', function (Blueprint $table) {
            $table->decimal('costo_por_gramo', 10, 4)->default(0.4)->change();
        });
    }
};
