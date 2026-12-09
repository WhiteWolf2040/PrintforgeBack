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
        Schema::create('usuario', function (Blueprint $table) {
            $table->bigInteger('id_usuario')->primary();
            $table->string('nombre', 150);
            $table->string('email', 150)->unique('usuario_email_key');
            $table->string('telefono_whatsapp', 20)->nullable();
            $table->string('whatsapp_apikey', 20)->nullable();
            $table->boolean('notif_email_activa')->default(true);
            $table->boolean('notif_whatsapp_activa')->default(false);
            $table->string('password');
            $table->enum('rol', ['admin', 'integrante'])->default('integrante');
            $table->boolean('activo')->default(true);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('usuario');
    }
};
