<?php

namespace Tests\Feature;

use App\Models\usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QuotationItemsAndEventInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_quote_saves_multiple_independently_calculated_items(): void
    {
        Sanctum::actingAs($this->admin(31));

        $primerProducto = $this->producto('Llavero', 10, 1);
        $segundoProducto = $this->producto('Mueble', 20, 2);

        $respuesta = $this->postJson('/api/cotizaciones', [
            ...$primerProducto,
            'cliente_id' => null,
            'cliente_nombre' => null,
            'cliente_telefono' => null,
            'cliente_email' => null,
            'cliente_notas' => null,
            'guardar_cliente' => false,
            'material_id' => null,
            'material_nombre' => null,
            'guardar_material' => false,
            'items' => [$primerProducto, $segundoProducto],
        ]);

        $respuesta->assertCreated()
            ->assertJsonPath('data.items.0.descripcion', 'Llavero')
            ->assertJsonPath('data.items.0.cantidad', 1)
            ->assertJsonPath('data.items.1.descripcion', 'Mueble')
            ->assertJsonPath('data.items.1.cantidad', 2)
            ->assertJsonPath('data.items.1.precio_unitario', '11.60')
            ->assertJsonPath('data.precio_final', 34.8);

        $this->assertDatabaseCount('cotizacion_items', 2);
    }

    public function test_event_inventory_accepts_manual_product_cost_price_and_quantity(): void
    {
        Sanctum::actingAs($this->admin(32));

        $evento = $this->postJson('/api/eventos', [
            'nombre' => 'Feria de prueba',
            'fecha' => '2026-12-10',
        ])->assertCreated()->json('data');

        $this->postJson("/api/eventos/{$evento['id_eventos']}/inventario", [
            'producto_nombre' => 'Llavero',
            'cantidad_preparada' => 15,
            'costo_unitario' => 20,
            'precio_unitario' => 30,
        ])->assertCreated()
            ->assertJsonPath('data.cantidad_preparada', 15)
            ->assertJsonPath('data.ganancia_potencial', 150)
            ->assertJsonPath('data.producto_nombre', 'Llavero');
    }

    public function test_event_inventory_product_can_update_all_editable_fields(): void
    {
        Sanctum::actingAs($this->admin(37));

        $evento = $this->postJson('/api/eventos', [
            'nombre' => 'Feria para editar inventario',
            'fecha' => '2026-12-19',
        ])->assertCreated()->json('data');

        $producto = $this->postJson("/api/eventos/{$evento['id_eventos']}/inventario", [
            'producto_nombre' => 'Llavero',
            'cantidad_preparada' => 8,
            'costo_unitario' => 10,
            'precio_unitario' => 20,
        ])->assertCreated()->json('data');

        $this->patchJson("/api/eventos/{$evento['id_eventos']}/inventario/{$producto['id_evento_inventario']}", [
            'cantidad_vendida' => 3,
        ])->assertOk();

        $this->patchJson("/api/eventos/{$evento['id_eventos']}/inventario/{$producto['id_evento_inventario']}", [
            'producto_nombre' => 'Llavero actualizado',
            'cantidad_preparada' => 10,
            'cantidad_vendida' => 5,
            'costo_unitario' => 15.5,
            'precio_unitario' => 40,
        ])->assertOk()
            ->assertJsonPath('data.producto_nombre', 'Llavero actualizado')
            ->assertJsonPath('data.cantidad_preparada', 10)
            ->assertJsonPath('data.cantidad_vendida', 5)
            ->assertJsonPath('data.costo_unitario', '15.50')
            ->assertJsonPath('data.precio_unitario', '40.00')
            ->assertJsonPath('data.ganancia_real', 122.5);

        $this->patchJson("/api/eventos/{$evento['id_eventos']}/inventario/{$producto['id_evento_inventario']}", [
            'cantidad_preparada' => 4,
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'Las piezas preparadas no pueden ser menos que las ya vendidas.');
    }

    public function test_pedido_can_update_description_and_delivery_date(): void
    {
        Sanctum::actingAs($this->admin(33));
        DB::table('pedidos')->insert([
            'id_pedidos' => 1,
            'descripcion' => 'Descripción anterior',
            'fecha_limite' => null,
            'estado' => 'cotizado',
            'monto_total' => 100,
        ]);

        $this->patchJson('/api/pedidos/1', [
            'descripcion' => 'Descripción actualizada',
            'fecha_limite' => '2026-12-20',
        ])->assertOk()
            ->assertJsonPath('data.descripcion', 'Descripción actualizada')
            ->assertJsonPath('data.fecha_limite', '2026-12-20');
    }

    public function test_cash_summary_carries_previous_month_closing_balance_forward(): void
    {
        Sanctum::actingAs($this->admin(34));
        DB::table('pedidos')->insert([
            'id_pedidos' => 2,
            'descripcion' => 'Pedido de prueba',
            'estado' => 'cotizado',
            'monto_total' => 150,
        ]);
        DB::table('pagos')->insert([
            'id_pagos' => 1,
            'pedido_id' => 2,
            'tipo' => 'anticipo',
            'monto' => 30000,
            'fecha' => '2026-11-10',
            'metodo_pago' => 'efectivo',
        ]);
        DB::table('gastos')->insert([
            'id_gastos' => 1,
            'categoria' => 'material',
            'descripcion' => 'Compra de material',
            'monto' => 8000,
            'fecha' => '2026-11-15',
        ]);
        DB::table('pagos')->insert([
            'id_pagos' => 2,
            'pedido_id' => 2,
            'tipo' => 'pago_final',
            'monto' => 10000,
            'fecha' => '2026-12-10',
            'metodo_pago' => 'efectivo',
        ]);
        DB::table('gastos')->insert([
            'id_gastos' => 2,
            'categoria' => 'luz',
            'descripcion' => 'Recibo de luz',
            'monto' => 12000,
            'fecha' => '2026-12-12',
        ]);

        $this->getJson('/api/pagos/resumen?mes=2026-12')
            ->assertOk()
            ->assertJsonPath('data.saldo_inicial', 22000)
            ->assertJsonPath('data.total_anticipos', 10000)
            ->assertJsonPath('data.total_gastos', 12000)
            ->assertJsonPath('data.saldo_antes_gastos', 32000)
            ->assertJsonPath('data.saldo_final', 20000)
            ->assertJsonPath('data.saldo_inicial_editado', false);
    }

    public function test_manual_cash_opening_balance_is_saved_and_used_for_future_months(): void
    {
        Sanctum::actingAs($this->admin(35));

        $this->putJson('/api/pagos/resumen', [
            'mes' => '2026-12',
            'saldo_inicial' => 50000,
        ])->assertOk()
            ->assertJsonPath('data.saldo_inicial', 50000)
            ->assertJsonPath('data.saldo_final', 50000)
            ->assertJsonPath('data.saldo_inicial_editado', true);

        $this->getJson('/api/pagos/resumen?mes=2027-01')
            ->assertOk()
            ->assertJsonPath('data.saldo_inicial', 50000);
    }

    public function test_only_realized_profit_from_finalized_events_counts_as_monthly_income(): void
    {
        Sanctum::actingAs($this->admin(36));

        $evento = $this->postJson('/api/eventos', [
            'nombre' => 'Merryland',
            'fecha' => '2026-12-19',
        ])->assertCreated()->json('data');

        $producto = $this->postJson("/api/eventos/{$evento['id_eventos']}/inventario", [
            'producto_nombre' => 'Producto de prueba',
            'cantidad_preparada' => 20,
            'costo_unitario' => 20,
            'precio_unitario' => 50,
        ])->assertCreated()->json('data');

        $this->patchJson("/api/eventos/{$evento['id_eventos']}/inventario/{$producto['id_evento_inventario']}", [
            'cantidad_vendida' => 10,
        ])->assertOk();

        $this->getJson('/api/pagos/resumen?mes=2026-12')
            ->assertOk()
            ->assertJsonPath('data.ingresos_eventos', 0)
            ->assertJsonPath('data.total_ingresos', 0);

        $this->patchJson("/api/eventos/{$evento['id_eventos']}", [
            'estado' => 'finalizado',
        ])->assertOk();

        $this->getJson('/api/pagos/resumen?mes=2026-12')
            ->assertOk()
            ->assertJsonPath('data.ingresos_eventos', 300)
            ->assertJsonPath('data.total_ingresos', 300)
            ->assertJsonPath('data.saldo_antes_gastos', 300)
            ->assertJsonPath('data.balance', 300);

        $this->getJson('/api/pagos/resumen?mes=2027-01')
            ->assertOk()
            ->assertJsonPath('data.saldo_inicial', 300);
    }

    private function admin(int $id): usuario
    {
        $admin = new usuario();
        $admin->forceFill([
            'id_usuario' => $id,
            'nombre' => 'Admin',
            'email' => "admin{$id}@example.test",
            'password' => bcrypt('password'),
            'rol' => 'admin',
            'activo' => true,
        ]);
        $admin->save();

        return $admin;
    }

    private function producto(string $descripcion, int $gramos, int $cantidad): array
    {
        return [
            'descripcion' => $descripcion,
            'tipo' => 'pequeno',
            'filamento_gramos' => $gramos,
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
            'reparto_empresa_pct' => 0.3,
            'reparto_dueno_pct' => 0.3,
            'reparto_honorarios_pct' => 0.4,
            'tipo_precio' => 'venta',
            'precio_personalizado' => null,
            'retener_isr' => false,
            'tipo_filamento' => null,
            'color_filamento' => null,
            'piezas_cantidad' => $cantidad,
            'descuento_mayoreo_pct' => 0,
        ];
    }
}
