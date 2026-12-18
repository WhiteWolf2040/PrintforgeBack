<?php
// app/Http/Controllers/Api/PedidoController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pedido;
use App\Models\Cotizacion;
use App\Models\Pago;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;

class PedidoController extends BaseController
{
    public function index(Request $request)
    {
        $pedidos = Pedido::with(['cliente', 'cotizacion', 'pagos'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(["success" => true, "data" => $pedidos]);
    }

    public function store(Request $request)
    {
        $validado = $request->validate([
            'cotizacion_id' => 'required|integer|exists:cotizaciones,id_cotizaciones',
            'fecha_limite'  => 'nullable|date',
        ]);

        $cotizacion = Cotizacion::findOrFail($validado['cotizacion_id']);

        $pedido = Pedido::create([
            'cotizacion_id' => $cotizacion->id_cotizaciones,
            'cliente_id'    => $cotizacion->cliente_id,
            'descripcion'   => $cotizacion->descripcion,
            'fecha_limite'  => $validado['fecha_limite'] ?? null,
            'estado'        => 'cotizado',
            'monto_total'   => $cotizacion->precio_final ?? $cotizacion->precio_venta,
            'creado_por'    => $request->user()->id_usuario,
        ]);

        $pedido->load(['cliente', 'cotizacion', 'pagos']);

        return response()->json(["success" => true, "data" => $pedido], 201);
    }

    public function updateEstado(Request $request, $id)
    {
        $pedido = Pedido::findOrFail($id);

        $validado = $request->validate([
            'estado'       => 'sometimes|in:cotizado,anticipo_pagado,en_produccion,entregado,cancelado',
            'fecha_limite' => 'sometimes|nullable|date',
            'descripcion'  => 'sometimes|nullable|string|max:255',
        ]);

        if (array_key_exists('fecha_limite', $validado)) {
            $validado['notificado_vencimiento'] = false;
        }

        $pedido->update($validado);
        $pedido->load(['cliente', 'cotizacion', 'pagos']);

        return response()->json(["success" => true, "data" => $pedido]);
    }

    // NUEVO: registra un anticipo y cambia el estado automáticamente.
    public function registrarAnticipo(Request $request, $id)
    {
        $pedido = Pedido::findOrFail($id);

        $validado = $request->validate([
            'monto'       => 'required|numeric|min:0.01',
            'fecha'       => 'required|date',
            'metodo_pago' => 'required|in:efectivo,transferencia,tarjeta,otro',
            'notas'       => 'nullable|string|max:255',
        ]);

        if ($validado['monto'] > (float) $pedido->monto_total) {
            return response()->json([
                "success" => false,
                "message" => "El anticipo no puede ser mayor al monto total del pedido.",
            ], 422);
        }

        Pago::create([
            'pedido_id'      => $pedido->id_pedidos,
            'tipo'           => 'anticipo',
            'monto'          => $validado['monto'],
            'fecha'          => $validado['fecha'],
            'metodo_pago'    => $validado['metodo_pago'],
            'notas'          => $validado['notas'] ?? null,
            'registrado_por' => $request->user()->id_usuario,
        ]);

        // Cambia el estado automáticamente a "anticipo_pagado",
        // pero solo si el pedido sigue en "cotizado" (no retrocede un pedido ya avanzado).
        if ($pedido->estado === 'cotizado') {
            $pedido->update(['estado' => 'anticipo_pagado']);
        }

        $pedido->load(['cliente', 'cotizacion', 'pagos']);

        return response()->json(["success" => true, "data" => $pedido], 201);
    }

    public function destroy($id)
    {
        $pedido = Pedido::findOrFail($id);
        $pedido->delete();

        return response()->json(["success" => true, "message" => "Pedido eliminado"]);
    }

    public function buscarPorFolio(Request $request)
    {
        $validado = $request->validate([
            'folio' => 'required|string',
        ]);

        $pedido = Pedido::with(['cliente', 'cotizacion', 'pagos'])
            ->where('folio', $validado['folio'])
            ->first();

        if (!$pedido) {
            return response()->json([
                "success" => false,
                "message" => "No se encontró ningún pedido con ese folio.",
            ], 404);
        }

        return response()->json(["success" => true, "data" => $pedido]);
    }
}