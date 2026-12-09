<?php
// app/Http/Controllers/Api/MaterialController.php
namespace App\Http\Controllers\Api;

use App\Models\Material;
use App\Models\Gasto;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\DB;

class MaterialController extends BaseController
{
    // Lista agrupada por tipo, con totales por tipo.
    public function index(Request $request)
    {
        $materiales = Material::where('activo', true)
            ->orderBy('tipo')
            ->orderBy('color')
            ->get();

        $agrupado = $materiales->groupBy('tipo')->map(function ($items, $tipo) {
            return [
                'tipo'              => $tipo,
                'total_rollos'      => round($items->sum('rollos_disponibles'), 2),
                'total_gramos'      => round($items->sum('stock_gramos'), 2),
                'total_valor'       => round($items->sum('valor_inventario'), 2),
                'colores'           => $items->values(),
            ];
        })->values();

        return response()->json(["success" => true, "data" => $agrupado]);
    }

    // Crea un nuevo color/tipo en el inventario (empieza en 0 stock).
    public function store(Request $request)
    {
        $validado = $request->validate([
            'nombre'            => 'required|string|max:100',
            'tipo'              => 'required|in:PLA,PLA+,PETG,ABS,TPU,Resina,Otro',
            'color'             => 'required|string|max:50',
            'peso_rollo_gramos' => 'required|numeric|min:1',
            'costo_rollo'       => 'nullable|numeric|min:0',
            'costo_por_gramo'   => 'sometimes|numeric|min:0',
        ]);

        $existe = Material::where('tipo', $validado['tipo'])
            ->where('color', $validado['color'])
            ->first();

        if ($existe) {
            return response()->json([
                "success" => false,
                "message" => "Ya existe un material de tipo {$validado['tipo']} y color {$validado['color']}.",
            ], 422);
        }

        $costoPorGramo = isset($validado['costo_por_gramo'])
            ? $validado['costo_por_gramo']
            : (isset($validado['costo_rollo'])
                ? round($validado['costo_rollo'] / $validado['peso_rollo_gramos'], 4)
                : 0.5);

        $material = Material::create([
            'nombre'            => $validado['nombre'],
            'tipo'              => $validado['tipo'],
            'color'             => $validado['color'],
            'costo_por_gramo'   => $costoPorGramo,
            'peso_rollo_gramos' => $validado['peso_rollo_gramos'],
            'stock_gramos'      => 0,
            'activo'            => true,
        ]);

        return response()->json(["success" => true, "data" => $material], 201);
    }

    public function update(Request $request, $id)
    {
        $material = Material::findOrFail($id);

        $validado = $request->validate([
            'nombre'            => 'sometimes|string|max:100',
            'costo_por_gramo'   => 'sometimes|numeric|min:0',
            'peso_rollo_gramos' => 'sometimes|numeric|min:1',
        ]);

        $material->update($validado);

        return response()->json(["success" => true, "data" => $material]);
    }

    // Registra la compra de uno o más rollos: suma stock Y crea el gasto automáticamente.
    public function registrarCompra(Request $request, $id)
    {
        $material = Material::findOrFail($id);

        $validado = $request->validate([
            'rollos'          => 'required|numeric|min:0.01',
            'costo_total'     => 'required|numeric|min:0.01',
            'fecha'           => 'required|date',
            'actualizar_costo_gramo' => 'boolean', // si true, recalcula costo_por_gramo con esta compra
        ]);

        $gramosComprados = $validado['rollos'] * $material->peso_rollo_gramos;
        $costoPorGramoCompra = $validado['costo_total'] / $gramosComprados;

        DB::transaction(function () use ($material, $validado, $gramosComprados, $costoPorGramoCompra, $request) {
            $material->stock_gramos += $gramosComprados;

            if ($request->boolean('actualizar_costo_gramo')) {
                $material->costo_por_gramo = round($costoPorGramoCompra, 4);
            }

            $material->save();

            Gasto::create([
                'categoria'      => 'material',
                'descripcion'    => "Compra de {$validado['rollos']} rollo(s) {$material->tipo} {$material->color}",
                'monto'          => $validado['costo_total'],
                'fecha'          => $validado['fecha'],
                'registrado_por' => $request->user()->id_usuario,
            ]);
        });

        return response()->json(["success" => true, "data" => $material->fresh()]);
    }

    public function destroy($id)
    {
        $material = Material::findOrFail($id);
        $material->update(['activo' => false]); // baja lógica, no se borra el histórico

        return response()->json(["success" => true, "message" => "Material dado de baja"]);
    }

    // Corrige el stock directamente (uso, merma, conteo físico). No genera gasto.
    public function ajustarStock(Request $request, $id)
    {
        $material = Material::findOrFail($id);

        $validado = $request->validate([
            'stock_gramos' => 'required|numeric|min:0',
            'motivo'       => 'nullable|string|max:255',
        ]);

        $material->update(['stock_gramos' => $validado['stock_gramos']]);

        return response()->json(["success" => true, "data" => $material->fresh()]);
    }

    // Eliminar categoría completa (solo si está vacía)
    public function destroyCategoria($tipo)
    {
        $materiales = Material::where('tipo', $tipo)->where('activo', true)->get();
        
        if ($materiales->count() > 0) {
            return response()->json([
                "success" => false,
                "message" => "No se puede eliminar la categoría porque tiene materiales activos."
            ], 422);
        }
        
        return response()->json([
            "success" => true,
            "message" => "Categoría {$tipo} eliminada."
        ]);
    }
}