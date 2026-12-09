<?php

namespace Tests\Feature;

use App\Models\usuario;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAuthenticationTest extends TestCase
{
    public function test_management_api_routes_require_authentication(): void
    {
        $this->getJson('/api/clientes')->assertUnauthorized();
        $this->getJson('/api/cotizaciones')->assertUnauthorized();
        $this->getJson('/api/pedidos')->assertUnauthorized();
        $this->getJson('/api/pagos')->assertUnauthorized();
        $this->getJson('/api/gastos')->assertUnauthorized();
        $this->getJson('/api/materiales')->assertUnauthorized();
        $this->getJson('/api/eventos')->assertUnauthorized();
        $this->postJson('/api/eventos', [])->assertUnauthorized();
        $this->putJson('/api/mi-cuenta/notificaciones', [])->assertUnauthorized();
    }

    public function test_integrante_cannot_mutate_events(): void
    {
        $integrante = new usuario();
        $integrante->forceFill(['id_usuario' => 17, 'rol' => 'integrante']);
        Sanctum::actingAs($integrante);

        $this->postJson('/api/eventos', [])->assertForbidden();
        $this->patchJson('/api/eventos/1', [])->assertForbidden();
        $this->deleteJson('/api/eventos/1')->assertForbidden();
        $this->postJson('/api/eventos/1/inventario', [])->assertForbidden();
        $this->patchJson('/api/eventos/1/inventario/1', [])->assertForbidden();
        $this->deleteJson('/api/eventos/1/inventario/1')->assertForbidden();
    }

    public function test_admin_reaches_event_validation(): void
    {
        $admin = new usuario();
        $admin->forceFill(['id_usuario' => 18, 'rol' => 'admin']);
        Sanctum::actingAs($admin);

        $this->postJson('/api/eventos', [])->assertUnprocessable();
    }
}
