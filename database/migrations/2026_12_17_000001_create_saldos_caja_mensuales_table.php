<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saldos_caja_mensuales', function (Blueprint $table) {
            $table->id();
            $table->char('mes', 7)->unique();
            $table->decimal('saldo_inicial', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saldos_caja_mensuales');
    }
};
