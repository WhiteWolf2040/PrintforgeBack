<?php
// app/Console/Commands/NotificarPedidosPorVencer.php
namespace App\Console\Commands;

use App\Mail\PedidoPorVencer;
use App\Models\Pedido;
use App\Models\Usuario;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class NotificarPedidosPorVencer extends Command
{
    protected $signature = 'pedidos:notificar-vencimientos';
    protected $description = 'Notifica a todo el equipo (correo y WhatsApp) los pedidos que vencen mañana';

    public function handle(WhatsAppService $whatsapp)
    {
        $manana = Carbon::tomorrow()->toDateString();

        $pedidos = Pedido::with('cliente')
            ->where('fecha_limite', $manana)
            ->where('notificado_vencimiento', false)
            ->whereNotIn('estado', ['entregado', 'cancelado'])
            ->get();

        if ($pedidos->isEmpty()) {
            $this->info('No hay pedidos por vencer mañana.');
            return;
        }

        // Equipo activo con al menos una notificación habilitada.
        $usuarios = Usuario::where('activo', true)
            ->where(function ($q) {
                $q->where('notif_email_activa', true)
                  ->orWhere('notif_whatsapp_activa', true);
            })
            ->get();

        if ($usuarios->isEmpty()) {
            $this->warn('No hay usuarios con notificaciones activadas.');
            return;
        }

        foreach ($pedidos as $pedido) {
            foreach ($usuarios as $usuario) {
                if ($usuario->notif_email_activa && $usuario->email) {
                    Mail::to($usuario->email)->send(new PedidoPorVencer($pedido));
                }

                if (
                    $usuario->notif_whatsapp_activa &&
                    $usuario->telefono_whatsapp &&
                    $usuario->whatsapp_apikey
                ) {
                    $mensaje = "⏰ Pedido {$pedido->folio} vence mañana ({$pedido->fecha_limite}).\n"
                        . "Cliente: " . ($pedido->cliente->nombre ?? 'Sin cliente') . "\n"
                        . "Descripción: " . ($pedido->descripcion ?? 'Sin descripción');

                    $whatsapp->enviar($usuario->telefono_whatsapp, $usuario->whatsapp_apikey, $mensaje);
                }
            }

            $pedido->update(['notificado_vencimiento' => true]);
            $this->info("Notificado pedido {$pedido->folio} a {$usuarios->count()} usuario(s).");
        }
    }
}