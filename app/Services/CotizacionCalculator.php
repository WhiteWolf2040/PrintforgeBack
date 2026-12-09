<?php

namespace App\Services;

class CotizacionCalculator
{
    public const IVA_PORCENTAJE = 16.0;
    public const ISR_RETENCION_PORCENTAJE = 1.25;
    public const MINIMO_MAYOREO = 10;

    public function calcular(array $datos): array
    {
        $costoFilamento = round($datos['filamento_gramos'] * $datos['filamento_costo_gramo'], 2);
        $costoLuz = round($datos['horas_luz'] * $datos['luz_costo_hora'], 2);
        $costoDesgaste = round($datos['desgaste_monto'], 2);
        $costoTiempoDiseno = round($datos['tiempo_diseno_monto'], 2);
        $costoArgollas = round($datos['argollas_cantidad'] * $datos['argollas_costo_unitario'], 2);
        $costoNfc = round($datos['nfc_cantidad'] * $datos['nfc_costo_unitario'], 2);
        $costoModelo3d = round($datos['modelo_3d_monto'] ?? 0, 2);
        $costoSwitches = round(($datos['switches_cantidad'] ?? 0) * ($datos['switches_costo_unitario'] ?? 0), 2);

        $costoBase = round(
            $costoFilamento
            + $costoLuz
            + $costoDesgaste
            + $costoTiempoDiseno
            + $costoArgollas
            + $costoNfc
            + $costoModelo3d
            + $costoSwitches,
            2
        );
        $costoPintura = ($datos['pintura_cantidad'] ?? 0) > 0
            ? round($costoBase * ($datos['pintura_costo_unitario'] ?? 0), 2)
            : 0.0;
        $costoTotal = round($costoBase + $costoPintura, 2);

        $precioVenta = round($costoTotal * $datos['margen_ganancia'], 2);
        $precioSugerido = round($precioVenta * 1.1, 2);
        $precioSeleccionado = match ($datos['tipo_precio']) {
            'sugerido' => $precioSugerido,
            'personalizado' => round($datos['precio_personalizado'], 2),
            default => $precioVenta,
        };

        $piezasCantidad = max(1, (int) ($datos['piezas_cantidad'] ?? 1));
        $descuentoPorcentaje = 0.0;
        $precioSubtotal = $precioSeleccionado;

        $ivaMonto = round($precioSubtotal * self::IVA_PORCENTAJE / 100, 2);
        $retencionIsrPorcentaje = !empty($datos['retener_isr'])
            ? self::ISR_RETENCION_PORCENTAJE
            : 0.0;
        $retencionIsrMonto = round($precioSubtotal * $retencionIsrPorcentaje / 100, 2);
        $precioFinal = round($precioSubtotal + $ivaMonto - $retencionIsrMonto, 2);
        $precioPorPieza = $piezasCantidad > 0
            ? round($precioFinal / $piezasCantidad, 2)
            : $precioFinal;

        $utilidad = round($precioSubtotal - $costoTotal, 2);

        return [
            'costo_filamento' => $costoFilamento,
            'costo_luz' => $costoLuz,
            'costo_desgaste' => $costoDesgaste,
            'costo_tiempo_diseno' => $costoTiempoDiseno,
            'costo_argollas' => $costoArgollas,
            'costo_nfc' => $costoNfc,
            'costo_pintura' => $costoPintura,
            'costo_modelo_3d' => $costoModelo3d,
            'costo_switches' => $costoSwitches,
            'costo_total' => $costoTotal,
            'precio_venta' => $precioVenta,
            'precio_subtotal' => $precioSubtotal,
            'descuento_mayoreo_pct' => $descuentoPorcentaje,
            'precio_con_descuento' => $precioSubtotal,
            'iva_porcentaje' => self::IVA_PORCENTAJE,
            'iva_monto' => $ivaMonto,
            'retencion_isr_porcentaje' => $retencionIsrPorcentaje,
            'retencion_isr_monto' => $retencionIsrMonto,
            'precio_final' => $precioFinal,
            'precio_por_pieza' => $precioPorPieza,
            'utilidad' => $utilidad,
            'reparto_empresa_monto' => round($utilidad * $datos['reparto_empresa_pct'], 2),
            'reparto_dueno_monto' => round($utilidad * $datos['reparto_dueno_pct'], 2),
            'reparto_honorarios_monto' => round($utilidad * $datos['reparto_honorarios_pct'], 2),
        ];
    }
}
