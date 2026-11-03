{{-- resources/views/emails/pedido-por-vencer.blade.php --}}
<!DOCTYPE html>
<html>
<body style="font-family: Arial, sans-serif; color: #222; padding: 16px;">
    <h2 style="color:#1e3a8a;">⏰ Pedido próximo a vencer</h2>
    <p><strong>Folio:</strong> {{ $pedido->folio }}</p>
    <p><strong>Cliente:</strong> {{ $pedido->cliente->nombre ?? 'Sin cliente asignado' }}</p>
    <p><strong>Descripción:</strong> {{ $pedido->descripcion ?? 'Sin descripción' }}</p>
    <p><strong>Fecha límite:</strong> {{ $pedido->fecha_limite }}</p>
    <p><strong>Estado actual:</strong> {{ $pedido->estado }}</p>
    <p><strong>Monto total:</strong> ${{ number_format($pedido->monto_total, 2) }}</p>
    <p style="margin-top:20px; color:#666; font-size:12px;">
        Este correo se generó automáticamente desde PrintForge.
    </p>
</body>
</html>