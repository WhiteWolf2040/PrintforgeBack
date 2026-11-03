<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cotizacion;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;

class CotizacionController extends BaseController
{
    /*
    ===============================
    LISTAR (las del taller, más recientes primero)
    ===============================
    */
    public function index(Request $request)
    {
        $cotizaciones = Cotizacion::orderBy('created_at', 'desc')->get();

        return response()->json([
            "success" => true,
            "data" => $cotizaciones
        ]);
    }

    /*
    ===============================
    GUARDAR
    ===============================
    */
    public function store(Request $request)
    {
        $validado = $request->validate([
            'cliente_id'              => 'nullable|integer',
            'material_id'             => 'nullable|integer',
            'descripcion'             => 'nullable|string|max:255',
            'tipo'                    => 'required|in:grande,pequeno',

            'filamento_gramos'        => 'required|numeric|min:0',
            'filamento_costo_gramo'   => 'required|numeric|min:0',
            'horas_luz'               => 'required|numeric|min:0',
            'luz_costo_hora'          => 'required|numeric|min:0',
            'desgaste_monto'          => 'required|numeric|min:0',
            'tiempo_diseno_monto'     => 'required|numeric|min:0',

            'argollas_cantidad'          => 'required|numeric|min:0',
            'argollas_costo_unitario'    => 'required|numeric|min:0',
            'nfc_cantidad'                => 'required|numeric|min:0',
            'nfc_costo_unitario'          => 'required|numeric|min:0',
            'pintura_cantidad'            => 'required|numeric|min:0',
            'pintura_costo_unitario'      => 'required|numeric|min:0',

            'margen_ganancia'          => 'required|numeric|min:0',
            'reparto_empresa_pct'      => 'required|numeric|min:0|max:1',
            'reparto_dueno_pct'        => 'required|numeric|min:0|max:1',
            'reparto_honorarios_pct'   => 'required|numeric|min:0|max:1',

            'tipo_precio'              => 'required|in:venta,sugerido,personalizado',
            'precio_personalizado'     => 'nullable|required_if:tipo_precio,personalizado|numeric|min:0',

            'tipo_filamento'           => 'nullable|string|max:50',
            'color_filamento'          => 'nullable|string|max:50',

            // Mayoreo (solo aplica cuando tipo = grande, pero se aceptan nulos)
            'piezas_cantidad'          => 'nullable|integer|min:0',
            'descuento_mayoreo_pct'    => 'nullable|numeric|min:0|max:100',
            'precio_con_descuento'     => 'nullable|numeric|min:0',
            'precio_por_pieza'         => 'nullable|numeric|min:0',
        ]);

        // --- Recalculamos todo en el servidor, misma fórmula que el React ---
        $costoFilamento = $validado['filamento_gramos'] * $validado['filamento_costo_gramo'];
        $costoLuz       = $validado['horas_luz'] * $validado['luz_costo_hora'];
        $costoArgollas  = $validado['argollas_cantidad'] * $validado['argollas_costo_unitario'];
        $costoNfc       = $validado['nfc_cantidad'] * $validado['nfc_costo_unitario'];
        $costoPintura   = $validado['pintura_cantidad'] * $validado['pintura_costo_unitario'];

        $costoTotal = $costoFilamento
            + $costoLuz
            + $validado['desgaste_monto']
            + $validado['tiempo_diseno_monto']
            + $costoArgollas
            + $costoNfc
            + $costoPintura;

        $precioVenta = $costoTotal * $validado['margen_ganancia'];
        $precioSugerido = $precioVenta * 1.1;

        $precioSeleccionado = match ($validado['tipo_precio']) {
            'sugerido'      => $precioSugerido,
            'personalizado' => $validado['precio_personalizado'],
            default         => $precioVenta,
        };

        // Mayoreo: solo aplica en "grande" y a partir de 10 piezas.
        $piezasCantidad = $validado['piezas_cantidad'] ?? 0;
        $descuentoPct = $validado['descuento_mayoreo_pct'] ?? 0;
        $aplicaMayoreo = $validado['tipo'] === 'grande' && $piezasCantidad >= 10 && $descuentoPct > 0;

        $precioConDescuento = $aplicaMayoreo
            ? $precioSeleccionado * (1 - ($descuentoPct / 100))
            : $precioSeleccionado;

        $precioPorPieza = ($validado['tipo'] === 'grande' && $piezasCantidad > 0)
            ? $precioConDescuento / $piezasCantidad
            : null;

        // El precio final es el que realmente se cobra (con o sin descuento).
        $precioFinal = $precioConDescuento;

        // Utilidad y reparto se calculan sobre el precio final que se cobra.
        $utilidad = $precioFinal - $costoTotal;

        $repartoEmpresaMonto    = $utilidad * $validado['reparto_empresa_pct'];
        $repartoDuenoMonto      = $utilidad * $validado['reparto_dueno_pct'];
        $repartoHonorariosMonto = $utilidad * $validado['reparto_honorarios_pct'];

        $cotizacion = Cotizacion::create([
            ...$validado,
            'piezas_cantidad'          => $validado['tipo'] === 'grande' ? $piezasCantidad : null,
            'descuento_mayoreo_pct'    => $aplicaMayoreo ? $descuentoPct : 0,
            'precio_con_descuento'     => $validado['tipo'] === 'grande' ? $precioConDescuento : null,
            'precio_por_pieza'         => $precioPorPieza,
            'costo_total'              => $costoTotal,
            'precio_venta'             => $precioVenta,
            'precio_final'             => $precioFinal,
            'utilidad'                 => $utilidad,
            'reparto_empresa_monto'    => $repartoEmpresaMonto,
            'reparto_dueno_monto'      => $repartoDuenoMonto,
            'reparto_honorarios_monto' => $repartoHonorariosMonto,
            'creado_por'               => $request->user()->id_usuario,
        ]);

        return response()->json([
            "success" => true,
            "data" => $cotizacion
        ], 201);
    }

    public function pendientes()
    {
        $cotizaciones = Cotizacion::with('cliente')
            ->whereDoesntHave('pedido')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(["success" => true, "data" => $cotizaciones]);
    }
}