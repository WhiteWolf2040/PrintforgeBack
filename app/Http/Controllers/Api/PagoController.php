<?php
// app/Http/Controllers/Api/PagoController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pago;
use App\Models\Gasto;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;

class PagoController extends BaseController
{
    // GET /pagos?mes=2026-08 (mes es opcional)
    public function index(Request $request)
    {
        $query = Pago::with(['pedido.cliente'])->orderBy('fecha', 'desc');
        $validado = $request->validate([
            'mes' => 'sometimes|date_format:Y-m',
        ]);

        if (isset($validado['mes'])) {
            [$anio, $mes] = explode('-', $validado['mes']);
            $query->whereYear('fecha', $anio)->whereMonth('fecha', $mes);
        }

        return response()->json(["success" => true, "data" => $query->get()]);
    }

    // GET /pagos/resumen?mes=2026-08
    public function resumen(Request $request)
    {
        $validado = $request->validate([
            'mes' => 'sometimes|date_format:Y-m',
        ]);
        $mes = $validado['mes'] ?? now()->format('Y-m');
        [$anio, $numeroMes] = explode('-', $mes);

        $totalAnticipos = Pago::whereYear('fecha', $anio)->whereMonth('fecha', $numeroMes)->sum('monto');
        $totalGastos = Gasto::whereYear('fecha', $anio)->whereMonth('fecha', $numeroMes)->sum('monto');

        return response()->json([
            "success" => true,
            "data" => [
                "mes"             => $mes,
                "total_anticipos" => (float) $totalAnticipos,
                "total_gastos"    => (float) $totalGastos,
                "balance"         => (float) $totalAnticipos - (float) $totalGastos,
            ]
        ]);
    }

    public function destroy($id)
    {
        Pago::findOrFail($id)->delete();

        return response()->json(["success" => true, "message" => "Pago eliminado"]);
    }
}