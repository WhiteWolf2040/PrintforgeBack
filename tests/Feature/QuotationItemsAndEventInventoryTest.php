<?php

namespace Tests\Feature;

use App\Models\usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
