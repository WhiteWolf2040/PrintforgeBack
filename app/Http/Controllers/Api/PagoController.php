<?php
// app/Http/Controllers/Api/PagoController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pago;
use App\Models\Gasto;
use App\Models\SaldoCajaMensual;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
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
        $inicioMes = Carbon::createFromFormat('Y-m', $mes)->startOfMonth()->toDateString();
        $totalAnticipos = Pago::whereYear('fecha', substr($mes, 0, 4))
            ->whereMonth('fecha', substr($mes, 5, 2))
            ->sum('monto');
        $totalGastos = Gasto::whereYear('fecha', substr($mes, 0, 4))
            ->whereMonth('fecha', substr($mes, 5, 2))
            ->sum('monto');
        $gananciaEventos = $this->gananciaEventos(
            fn ($query) => $query
                ->whereYear('eventos.fecha', substr($mes, 0, 4))
                ->whereMonth('eventos.fecha', substr($mes, 5, 2))
        );
        $saldoInicial = $this->calcularSaldoInicial($mes, $inicioMes);
        $totalIngresos = (float) $totalAnticipos + $gananciaEventos;
        $balance = $totalIngresos - (float) $totalGastos;

        return response()->json([
            "success" => true,
            "data" => [
                "mes"             => $mes,
                "total_anticipos" => (float) $totalAnticipos,
                "ingresos_eventos" => $gananciaEventos,
                "total_ingresos" => $totalIngresos,
                "total_gastos"    => (float) $totalGastos,
                "balance"         => $balance,
                "saldo_inicial"   => $saldoInicial,
                "saldo_antes_gastos" => round($saldoInicial + $totalIngresos, 2),
                "saldo_final"     => round($saldoInicial + $balance, 2),
                "saldo_inicial_editado" => SaldoCajaMensual::where('mes', $mes)->exists(),
            ]
        ]);
    }

    public function actualizarSaldoInicial(Request $request)
    {
        $validado = $request->validate([
            'mes' => 'required|date_format:Y-m',
            'saldo_inicial' => 'required|numeric',
        ]);

        SaldoCajaMensual::updateOrCreate(
            ['mes' => $validado['mes']],
            ['saldo_inicial' => round((float) $validado['saldo_inicial'], 2)]
        );

        return $this->resumen(new Request(['mes' => $validado['mes']]));
    }

    private function calcularSaldoInicial(string $mes, string $inicioMes): float
    {
        $saldoMes = SaldoCajaMensual::where('mes', $mes)->first();
        if ($saldoMes) {
            return (float) $saldoMes->saldo_inicial;
        }

        $saldoAnterior = SaldoCajaMensual::where('mes', '<', $mes)
            ->orderByDesc('mes')
            ->first();

        if ($saldoAnterior) {
            $inicioAncla = Carbon::createFromFormat('Y-m', $saldoAnterior->mes)
                ->startOfMonth()
                ->toDateString();
            $saldoAcumulado = (float) $saldoAnterior->saldo_inicial;
        } else {
            $inicioAncla = null;
            $saldoAcumulado = 0;
        }

        $pagos = Pago::query()
            ->where('fecha', '<', $inicioMes)
            ->when($inicioAncla, fn ($query) => $query->where('fecha', '>=', $inicioAncla))
            ->sum('monto');
        $gananciaEventos = $this->gananciaEventos(
            fn ($query) => $query
                ->where('eventos.fecha', '<', $inicioMes)
                ->when($inicioAncla, fn ($eventos) => $eventos->where('eventos.fecha', '>=', $inicioAncla))
        );
        $gastos = Gasto::query()
            ->where('fecha', '<', $inicioMes)
            ->when($inicioAncla, fn ($query) => $query->where('fecha', '>=', $inicioAncla))
            ->sum('monto');

        return round($saldoAcumulado + (float) $pagos + $gananciaEventos - (float) $gastos, 2);
    }

    private function gananciaEventos(callable $filtro): float
    {
        $query = DB::table('evento_inventario')
            ->join('eventos', 'eventos.id_eventos', '=', 'evento_inventario.evento_id')
            ->where('eventos.estado', 'finalizado');
        $filtro($query);

        return round((float) $query->sum(DB::raw(
            'evento_inventario.cantidad_vendida * (evento_inventario.precio_unitario - evento_inventario.costo_unitario)'
        )), 2);
    }

    public function destroy($id)
    {
        Pago::findOrFail($id)->delete();

        return response()->json(["success" => true, "message" => "Pago eliminado"]);
    }
}