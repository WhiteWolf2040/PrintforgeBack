<?php

namespace App\Console\Commands;

use App\Services\WhatsAppService;
use Illuminate\Console\Command;

class TestWhatsApp extends Command
{
    protected $signature = 'whatsapp:test {telefono} {apikey}';
    protected $description = 'Envía un WhatsApp de prueba usando CallMeBot';

    public function handle(WhatsAppService $whatsapp)
    {
        $telefono = $this->argument('telefono');
        $apikey = $this->argument('apikey');

        $this->info("Enviando mensaje de prueba a {$telefono}...");

        $ok = $whatsapp->enviar($telefono, $apikey, 'Mensaje de prueba desde PrintForge 🚀');

        if ($ok) {
            $this->info('✅ Mensaje enviado correctamente.');
        } else {
            $this->error('❌ No se pudo enviar. Revisa storage/logs/laravel.log para más detalles.');
        }
    }
}