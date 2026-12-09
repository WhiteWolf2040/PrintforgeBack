<?php
// app/Http/Controllers/Api/GastoController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Gasto;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;

class GastoController extends BaseController
{
    // GET /gastos?mes=2026-08 (mes es opcional)
    public function index(Request $request)
    {
        $query = Gasto::with('registrador')->orderBy('fecha', 'desc');
        $validado = $request->validate([
            'mes' => 'sometimes|date_format:Y-m',
        ]);

        if (isset($validado['mes'])) {
            [$anio, $mes] = explode('-', $validado['mes']);
            $query->whereYear('fecha', $anio)->whereMonth('fecha', $mes);
        }

        return response()->json(["success" => true, "data" => $query->get()]);
    }

    public function store(Request $request)
    {
        $validado = $request->validate([
            'categoria'   => 'required|in:material,luz,mantenimiento,herramientas,publicidad,otro',
            'descripcion' => 'required|string|max:255',
            'monto'       => 'required|numeric|min:0.01',
            'fecha'       => 'required|date',
        ]);

        $gasto = Gasto::create([
            ...$validado,
            'registrado_por' => $request->user()->id_usuario,
        ]);

        return response()->json(["success" => true, "data" => $gasto], 201);
    }

    public function update(Request $request, $id)
    {
        $gasto = Gasto::findOrFail($id);

        $validado = $request->validate([
            'categoria'   => 'sometimes|in:material,luz,mantenimiento,herramientas,publicidad,otro',
            'descripcion' => 'sometimes|string|max:255',
            'monto'       => 'sometimes|numeric|min:0.01',
            'fecha'       => 'sometimes|date',
        ]);

        $gasto->update($validado);

        return response()->json(["success" => true, "data" => $gasto]);
    }

    public function destroy($id)
    {
        Gasto::findOrFail($id)->delete();

        return response()->json(["success" => true, "message" => "Gasto eliminado"]);
    }
}