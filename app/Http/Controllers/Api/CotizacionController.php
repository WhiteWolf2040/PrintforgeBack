<?php

namespace App\Http\Controllers\Api;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\DB;
use App\Services\CotizacionCalculator;

class CotizacionController extends BaseController
{
    /*
    ===============================
    LISTAR (las del taller, más recientes primero)
    ===============================
    */
    public function index(Request $request)
    {
        $validado = $request->validate([
            'tipo' => 'sometimes|in:grande,pequeno',
        ]);
        $consulta = Cotizacion::with(['cliente', 'items'])->orderBy('created_at', 'desc');

        if (isset($validado['tipo'])) {
            $consulta->where('tipo', $validado['tipo']);
        }

        $cotizaciones = $consulta->get();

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
    public function store(Request $request, CotizacionCalculator $calculadora)
    {
        $reglas = [
            'cliente_id'              => 'nullable|integer|exists:clientes,id_cliente',
            'cliente_nombre'          => 'nullable|required_if:guardar_cliente,true|string|max:150',
            'cliente_telefono'        => 'nullable|string|max:30',
            'cliente_email'           => 'nullable|email|max:150',
            'cliente_notas'           => 'nullable|string|max:500',
            'guardar_cliente'         => 'sometimes|boolean',
            'material_id'             => 'nullable|integer|exists:materiales,id_materiales',
            'guardar_material'        => 'sometimes|boolean',
            'material_nombre'         => 'nullable|required_if:guardar_material,true|string|max:100',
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
            'modelo_3d_monto'             => 'sometimes|numeric|min:0',
            'switches_cantidad'           => 'sometimes|integer|min:0',
            'switches_costo_unitario'     => 'sometimes|numeric|min:0',

            'margen_ganancia'          => 'required|numeric|min:0',
            'reparto_empresa_pct'      => 'required|numeric|min:0|max:1',
            'reparto_dueno_pct'        => 'required|numeric|min:0|max:1',
            'reparto_honorarios_pct'   => 'required|numeric|min:0|max:1',

            'tipo_precio'              => 'required|in:venta,sugerido,personalizado',
            'precio_personalizado'     => 'nullable|required_if:tipo_precio,personalizado|numeric|gt:0',
            'retener_isr'              => 'sometimes|boolean',

            'tipo_filamento'           => 'nullable|required_if:guardar_material,true|in:PLA,PLA+,PETG,ABS,TPU,Resina,Otro',
            'color_filamento'          => 'nullable|required_if:guardar_material,true|string|max:50',

            'piezas_cantidad'          => 'required_if:tipo,grande|nullable|integer|min:1',
            'descuento_mayoreo_pct'    => 'nullable|numeric|min:0|max:100',
            'items'                    => 'sometimes|array|min:1|max:50',
        ];

        $reglasItem = [
            'descripcion' => 'required|string|max:255',
            'tipo' => 'required|in:grande,pequeno',
            'filamento_gramos' => 'required|numeric|min:0',
            'filamento_costo_gramo' => 'required|numeric|min:0',
            'horas_luz' => 'required|numeric|min:0',
            'luz_costo_hora' => 'required|numeric|min:0',
            'desgaste_monto' => 'required|numeric|min:0',
            'tiempo_diseno_monto' => 'required|numeric|min:0',
            'argollas_cantidad' => 'required|numeric|min:0',
            'argollas_costo_unitario' => 'required|numeric|min:0',
            'nfc_cantidad' => 'required|numeric|min:0',
            'nfc_costo_unitario' => 'required|numeric|min:0',
            'pintura_cantidad' => 'required|numeric|min:0',
            'pintura_costo_unitario' => 'required|numeric|min:0',
            'modelo_3d_monto' => 'required|numeric|min:0',
            'switches_cantidad' => 'required|integer|min:0',
            'switches_costo_unitario' => 'required|numeric|min:0',
            'margen_ganancia' => 'required|numeric|min:0',
            'reparto_empresa_pct' => 'required|numeric|min:0|max:1',
            'reparto_dueno_pct' => 'required|numeric|min:0|max:1',
            'reparto_honorarios_pct' => 'required|numeric|min:0|max:1',
            'tipo_precio' => 'required|in:venta,sugerido,personalizado',
            'precio_personalizado' => 'nullable|numeric|gt:0',
            'retener_isr' => 'sometimes|boolean',
            'tipo_filamento' => 'nullable|in:PLA,PLA+,PETG,ABS,TPU,Resina,Otro',
            'color_filamento' => 'nullable|string|max:50',
            'material_nombre' => 'nullable|string|max:100',
            'piezas_cantidad' => 'required|integer|min:1',
        ];
        foreach ($reglasItem as $campo => $regla) {
            $reglas["items.*.$campo"] = $regla;
        }
        $validado = $request->validate($reglas);

        if (!empty($validado['guardar_cliente']) && !empty($validado['cliente_id'])) {
            return response()->json([
                'success' => false,
                'message' => 'El cliente ya está registrado y vinculado.',
            ], 422);
        }

        if (!empty($validado['guardar_material']) && !empty($validado['material_id'])) {
            return response()->json([
                'success' => false,
                'message' => 'El material ya está seleccionado del inventario.',
            ], 422);
        }

        $camposItem = array_keys($reglasItem);
        $items = $validado['items'] ?? [array_intersect_key($validado, array_flip($camposItem))];
        if (!isset($validado['items']) && ($items[0]['tipo'] ?? null) === 'pequeno') {
            $items[0]['piezas_cantidad'] ??= 1;
        }
        if (!empty($validado['guardar_material'])) {
            foreach ($items as $indice => $item) {
                if (empty($item['tipo_filamento']) || empty($item['color_filamento'])) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Cada material que se guarde debe tener tipo y color.',
                        'errors' => ["items.$indice.color_filamento" => ['Selecciona tipo y color del material.']],
                    ], 422);
                }
            }
        }
        foreach ($items as $indice => $item) {
            if (($item['tipo_precio'] ?? null) === 'personalizado' && (float) ($item['precio_personalizado'] ?? 0) <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cada producto con precio personalizado debe tener un precio mayor a cero.',
                    'errors' => ["items.$indice.precio_personalizado" => ['Ingresa un precio personalizado válido.']],
                ], 422);
            }
        }
        $items = array_map(function ($item) use ($calculadora) {
            $item['retener_isr'] ??= false;
            $item['modelo_3d_monto'] ??= 0;
            $item['switches_cantidad'] ??= 0;
            $item['switches_costo_unitario'] ??= 0;
            $item['descuento_mayoreo_pct'] = 0;
            return ['input' => $item, 'calculados' => $calculadora->calcular($item)];
        }, $items);

        $camposAcumulables = [
            'costo_filamento', 'costo_luz', 'costo_desgaste', 'costo_tiempo_diseno',
            'costo_argollas', 'costo_nfc', 'costo_pintura', 'costo_modelo_3d',
            'costo_switches', 'costo_total', 'precio_venta', 'precio_subtotal',
            'iva_monto', 'retencion_isr_monto', 'precio_final', 'utilidad',
            'reparto_empresa_monto', 'reparto_dueno_monto', 'reparto_honorarios_monto',
            'precio_con_descuento',
        ];
        $calculados = $items[0]['calculados'];
        foreach ($camposAcumulables as $campo) {
            $calculados[$campo] = round(array_sum(array_column(array_column($items, 'calculados'), $campo)), 2);
        }
        $calculados['precio_por_pieza'] = count($items) === 1
            ? $items[0]['calculados']['precio_por_pieza']
            : null;

        $cotizacion = DB::transaction(function () use ($validado, $calculados, $items, $request, $camposItem) {
            if (!empty($validado['guardar_cliente'])) {
                $cliente = Cliente::create([
                    'nombre' => $validado['cliente_nombre'],
                    'telefono' => $validado['cliente_telefono'] ?? null,
                    'email' => $validado['cliente_email'] ?? null,
                    'notas' => $validado['cliente_notas'] ?? null,
                ]);
                $validado['cliente_id'] = $cliente->id_cliente;
            }

            if (!empty($validado['guardar_material'])) {
                foreach ($items as $indice => $item) {
                    $entrada = $item['input'];
                    $material = Material::where('tipo', $entrada['tipo_filamento'])
                        ->where('color', $entrada['color_filamento'])
                        ->first();

                    if (!$material) {
                        $material = Material::create([
                            'nombre' => $entrada['material_nombre'] ?? "{$entrada['tipo_filamento']} {$entrada['color_filamento']}",
                            'tipo' => $entrada['tipo_filamento'],
                            'color' => $entrada['color_filamento'],
                            'costo_por_gramo' => $entrada['filamento_costo_gramo'],
                            'peso_rollo_gramos' => 1000,
                            'stock_gramos' => 0,
                            'activo' => true,
                        ]);
                    }

                    if ($indice === 0) {
                        $validado['material_id'] = $material->id_materiales;
                    }
                }
            }

            unset(
                $validado['guardar_cliente'],
                $validado['guardar_material'],
                $validado['material_nombre'],
                $validado['items']
            );

            $primerItem = $items[0]['input'];
            $datosCotizacion = array_intersect_key($primerItem, array_flip($camposItem));
            $datosCotizacion['piezas_cantidad'] = array_sum(array_column(
                array_column($items, 'input'),
                'piezas_cantidad'
            ));

            $cotizacion = Cotizacion::create([
                ...$validado,
                ...$datosCotizacion,
                'tipo' => $primerItem['tipo'],
                'descuento_mayoreo_pct' => 0,
                ...$calculados,
                'creado_por' => $request->user()->id_usuario,
            ]);

            foreach ($items as $item) {
                $cotizacion->items()->create([
                    'descripcion' => $item['input']['descripcion'],
                    'cantidad' => $item['input']['piezas_cantidad'],
                    'precio_unitario' => $item['calculados']['precio_por_pieza'],
                    'total' => $item['calculados']['precio_final'],
                    'costo_total' => $item['calculados']['costo_total'],
                    'precio_subtotal' => $item['calculados']['precio_subtotal'],
                    'iva_monto' => $item['calculados']['iva_monto'],
                    'retencion_isr_monto' => $item['calculados']['retencion_isr_monto'],
                    'utilidad' => $item['calculados']['utilidad'],
                ]);
            }

            return $cotizacion;
        });

        return response()->json([
            "success" => true,
            "data" => $cotizacion->load(['cliente', 'material', 'items'])
        ], 201);
    }

    public function pendientes()
    {
        $cotizaciones = Cotizacion::with(['cliente', 'items'])
            ->whereDoesntHave('pedido')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(["success" => true, "data" => $cotizaciones]);
    }
}