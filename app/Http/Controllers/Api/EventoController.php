<?php

namespace App\Http\Controllers\Api;

use App\Models\Evento;
use App\Models\EventoInventario;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;

class EventoController extends BaseController
{
    public function index()
    {
        $eventos = Evento::with('inventario.cotizacion')
            ->orderByDesc('fecha')
            ->orderByDesc('id_eventos')
            ->get();

        return response()->json(['success' => true, 'data' => $eventos]);
    }

    public function store(Request $request)
    {
        $validado = $request->validate([
            'nombre' => 'required|string|max:150',
            'fecha' => 'required|date',
            'ubicacion' => 'nullable|string|max:255',
            'descripcion' => 'nullable|string|max:2000',
        ]);

        $evento = Evento::create([
            ...$validado,
            'estado' => 'planeado',
            'creado_por' => $request->user()->id_usuario,
        ]);

        return response()->json(['success' => true, 'data' => $evento], 201);
    }

    public function show($id)
    {
        $evento = Evento::with('inventario.cotizacion')->findOrFail($id);

        return response()->json(['success' => true, 'data' => $evento]);
    }

    public function update(Request $request, $id)
    {
        $evento = Evento::findOrFail($id);
        $validado = $request->validate([
            'nombre' => 'sometimes|required|string|max:150',
            'fecha' => 'sometimes|required|date',
            'ubicacion' => 'sometimes|nullable|string|max:255',
            'descripcion' => 'sometimes|nullable|string|max:2000',
            'estado' => 'sometimes|required|in:planeado,activo,finalizado',
        ]);
        $evento->update($validado);

        return response()->json([
            'success' => true,
            'data' => $evento->fresh('inventario.cotizacion'),
        ]);
    }

    public function destroy($id)
    {
        $evento = Evento::with('inventario')->findOrFail($id);
        if ($evento->inventario->contains(fn (EventoInventario $item) => $item->cantidad_vendida > 0)) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar un evento con productos vendidos.',
            ], 422);
        }

        $evento->delete();

        return response()->json(['success' => true, 'message' => 'Evento eliminado.']);
    }

    public function storeInventario(Request $request, $eventoId)
    {
        $validado = $request->validate([
            'producto_nombre' => 'required|string|max:255',
            'cantidad_preparada' => 'required|integer|min:1',
            'costo_unitario' => 'required|numeric|min:0',
            'precio_unitario' => 'required|numeric|gt:0',
        ]);
        $evento = Evento::findOrFail($eventoId);
        if ($evento->estado === 'finalizado') {
            return response()->json([
                'success' => false,
                'message' => 'No se puede modificar el inventario de un evento finalizado.',
            ], 422);
        }

        $item = EventoInventario::create([
            'evento_id' => $evento->id_eventos,
            'cotizacion_id' => null,
            'producto_nombre' => trim($validado['producto_nombre']),
            'cantidad_preparada' => $validado['cantidad_preparada'],
            'cantidad_vendida' => 0,
            'costo_unitario' => round((float) $validado['costo_unitario'], 2),
            'precio_unitario' => round((float) $validado['precio_unitario'], 2),
        ]);

        return response()->json([
            'success' => true,
            'data' => $item->load('cotizacion'),
        ], 201);
    }

    public function updateInventario(Request $request, $eventoId, $itemId)
    {
        $validado = $request->validate([
            'producto_nombre' => 'sometimes|required|string|max:255',
            'cantidad_preparada' => 'sometimes|required|integer|min:1',
            'cantidad_vendida' => 'sometimes|required|integer|min:0',
            'costo_unitario' => 'sometimes|required|numeric|min:0',
            'precio_unitario' => 'sometimes|required|numeric|gt:0',
        ]);
        if ($validado === []) {
            return response()->json([
                'success' => false,
                'message' => 'Indica al menos un campo del producto para actualizar.',
            ], 422);
        }

        $evento = Evento::findOrFail($eventoId);
        if ($evento->estado === 'finalizado') {
            return response()->json([
                'success' => false,
                'message' => 'No se puede modificar el inventario de un evento finalizado.',
            ], 422);
        }

        $item = EventoInventario::where('evento_id', $evento->id_eventos)
            ->findOrFail($itemId);
        $cantidadPreparada = $validado['cantidad_preparada'] ?? $item->cantidad_preparada;
        $cantidadVendida = $validado['cantidad_vendida'] ?? $item->cantidad_vendida;
        if ($cantidadVendida > $cantidadPreparada) {
            return response()->json([
                'success' => false,
                'message' => 'Las piezas preparadas no pueden ser menos que las ya vendidas.',
            ], 422);
        }

        if (isset($validado['producto_nombre'])) {
            $validado['producto_nombre'] = trim($validado['producto_nombre']);
        }
        foreach (['costo_unitario', 'precio_unitario'] as $campoPrecio) {
            if (isset($validado[$campoPrecio])) {
                $validado[$campoPrecio] = round((float) $validado[$campoPrecio], 2);
            }
        }
        $item->update($validado);

        return response()->json(['success' => true, 'data' => $item->fresh('cotizacion')]);
    }

    public function destroyInventario($eventoId, $itemId)
    {
        $evento = Evento::findOrFail($eventoId);
        if ($evento->estado === 'finalizado') {
            return response()->json([
                'success' => false,
                'message' => 'No se puede modificar el inventario de un evento finalizado.',
            ], 422);
        }

        $item = EventoInventario::where('evento_id', $evento->id_eventos)
            ->findOrFail($itemId);
        if ($item->cantidad_vendida > 0) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede quitar un producto que ya tiene ventas registradas.',
            ], 422);
        }

        $item->delete();

        return response()->json(['success' => true, 'message' => 'Producto eliminado del evento.']);
    }
}
