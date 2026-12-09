<?php

namespace Tests\Unit;

use App\Services\CotizacionCalculator;
use PHPUnit\Framework\TestCase;

class CotizacionCalculatorTest extends TestCase
{
    public function test_small_service_includes_iva_and_optional_isr_retention(): void
    {
        $calculadora = new CotizacionCalculator();
        $resultado = $calculadora->calcular($this->datosBase([
            'tipo' => 'pequeno',
            'filamento_gramos' => 21,
            'horas_luz' => 0.5,
            'desgaste_monto' => 2,
            'tiempo_diseno_monto' => 3,
            'argollas_cantidad' => 1,
        ]));

        $this->assertSame(18.47, $resultado['costo_total']);
        $this->assertSame(36.94, $resultado['precio_subtotal']);
        $this->assertSame(5.91, $resultado['iva_monto']);
        $this->assertSame(42.85, $resultado['precio_final']);

        $conRetencion = $calculadora->calcular($this->datosBase([
            'tipo' => 'pequeno',
            'filamento_gramos' => 21,
            'horas_luz' => 0.5,
            'desgaste_monto' => 2,
            'tiempo_diseno_monto' => 3,
            'argollas_cantidad' => 1,
            'retener_isr' => true,
        ]));

        $this->assertSame(0.46, $conRetencion['retencion_isr_monto']);
        $this->assertSame(42.39, $conRetencion['precio_final']);
    }

    public function test_large_service_breakdown_matches_the_reference_sheet(): void
    {
        $resultado = (new CotizacionCalculator())->calcular($this->datosBase([
            'tipo' => 'grande',
            'filamento_gramos' => 123,
            'horas_luz' => 7.5,
            'desgaste_monto' => 45,
            'tiempo_diseno_monto' => 20,
            'argollas_cantidad' => 15,
            'piezas_cantidad' => 15,
        ]));

        $this->assertSame(171.05, $resultado['costo_total']);
        $this->assertSame(342.10, $resultado['precio_subtotal']);
        $this->assertSame(54.74, $resultado['iva_monto']);
        $this->assertSame(396.84, $resultado['precio_final']);
        $this->assertSame(26.46, $resultado['precio_por_pieza']);
    }

    public function test_large_service_does_not_apply_wholesale_discount(): void
    {
        $calculadora = new CotizacionCalculator();
        $datos = $this->datosBase([
            'tipo' => 'grande',
            'filamento_gramos' => 123,
            'horas_luz' => 7.5,
            'desgaste_monto' => 45,
            'tiempo_diseno_monto' => 20,
            'argollas_cantidad' => 15,
            'piezas_cantidad' => 9,
            'descuento_mayoreo_pct' => 10,
        ]);

        $resultado = $calculadora->calcular($datos);
        $this->assertSame(0.0, $resultado['descuento_mayoreo_pct']);
        $this->assertSame($resultado['precio_venta'], $resultado['precio_subtotal']);
    }

    private function datosBase(array $sobrescrituras): array
    {
        return array_merge([
            'tipo' => 'pequeno',
            'filamento_gramos' => 0,
            'filamento_costo_gramo' => 0.5,
            'horas_luz' => 0,
            'luz_costo_hora' => 3,
            'desgaste_monto' => 0,
            'tiempo_diseno_monto' => 0,
            'argollas_cantidad' => 0,
            'argollas_costo_unitario' => 1.47,
            'nfc_cantidad' => 0,
            'nfc_costo_unitario' => 2.59,
            'pintura_cantidad' => 0,
            'pintura_costo_unitario' => 0.3,
            'modelo_3d_monto' => 0,
            'switches_cantidad' => 0,
            'switches_costo_unitario' => 5,
            'margen_ganancia' => 2,
            'tipo_precio' => 'venta',
            'precio_personalizado' => 0,
            'piezas_cantidad' => null,
            'descuento_mayoreo_pct' => 0,
            'retener_isr' => false,
            'reparto_empresa_pct' => 0.3,
            'reparto_dueno_pct' => 0.3,
            'reparto_honorarios_pct' => 0.4,
        ], $sobrescrituras);
    }
}
