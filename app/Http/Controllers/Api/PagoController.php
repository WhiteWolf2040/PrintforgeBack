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

        if ($request->filled('mes')) {
            $query->whereRaw("DATE_FORMAT(fecha, '%Y-%m') = ?", [$request->mes]);
        }

        return response()->json(["success" => true, "data" => $query->get()]);
    }

    // GET /pagos/resumen?mes=2026-08
    public function resumen(Request $request)
    {
        $mes = $request->get('mes', now()->format('Y-m'));

        $totalAnticipos = Pago::whereRaw("DATE_FORMAT(fecha, '%Y-%m') = ?", [$mes])->sum('monto');
        $totalGastos = Gasto::whereRaw("DATE_FORMAT(fecha, '%Y-%m') = ?", [$mes])->sum('monto');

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