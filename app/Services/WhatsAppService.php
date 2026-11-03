<?php
// app/Services/WhatsAppService.php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    public function enviar(string $telefono, string $apikey, string $mensaje): bool
    {
        if (!$telefono || !$apikey) {
            return false;
        }

        $response = Http::get('https://api.callmebot.com/whatsapp.php', [
            'phone'  => $telefono,
            'text'   => $mensaje,
            'apikey' => $apikey,
        ]);

        if (!$response->successful()) {
            Log::warning('WhatsApp: no se pudo enviar el mensaje.', [
                'telefono' => $telefono,
                'body' => $response->body(),
            ]);
        }

        return $response->successful();
    }
}