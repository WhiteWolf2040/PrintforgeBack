<?php

namespace Tests\Feature;

use App\Models\usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_login_only_accepts_gmail_addresses(): void
    {
        $this->postJson('/api/login', [
            'email' => 'admin@example.com',
            'password' => 'secret',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Inicia sesión con una cuenta @gmail.com.');
    }

    public function test_password_login_does_not_create_an_unregistered_user(): void
    {
        $this->postJson('/api/login', [
            'email' => 'unregistered@gmail.com',
            'password' => 'secret-password',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath(
                'message',
                'No tienes acceso a esta aplicación o las credenciales son incorrectas.'
            );

        $this->assertDatabaseMissing('usuario', ['email' => 'unregistered@gmail.com']);
    }

    public function test_existing_gmail_user_can_login_with_password(): void
    {
        $this->crearUsuario('admin@gmail.com');

        $this->postJson('/api/login', [
            'email' => 'ADMIN@gmail.com',
            'password' => 'secret-password',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.usuario.email', 'admin@gmail.com')
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_google_login_verifies_and_authenticates_an_existing_gmail_user(): void
    {
        config(['services.google.client_id' => 'web-client-id']);
        $this->crearUsuario('admin@gmail.com');
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'web-client-id',
                'iss' => 'https://accounts.google.com',
                'sub' => 'google-user-id',
                'email' => 'admin@gmail.com',
                'email_verified' => 'true',
            ]),
        ]);

        $this->postJson('/api/login/google', ['credential' => 'google-id-token'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.usuario.email', 'admin@gmail.com')
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_google_login_requires_a_configured_client_id(): void
    {
        config(['services.google.client_id' => null]);

        $this->postJson('/api/login/google', ['credential' => 'google-id-token'])
            ->assertServiceUnavailable()
            ->assertJsonPath('success', false);
    }

    public function test_google_login_does_not_create_new_accounts(): void
    {
        config(['services.google.client_id' => 'web-client-id']);
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'web-client-id',
                'iss' => 'accounts.google.com',
                'sub' => 'google-user-id',
                'email' => 'new-user@gmail.com',
                'email_verified' => 'true',
            ]),
        ]);

        $this->postJson('/api/login/google', ['credential' => 'google-id-token'])
            ->assertForbidden()
            ->assertJsonPath('success', false);

        $this->assertDatabaseMissing('usuario', ['email' => 'new-user@gmail.com']);
    }

    public function test_google_login_rejects_tokens_for_another_client_id(): void
    {
        config(['services.google.client_id' => 'web-client-id']);
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'another-client-id',
                'iss' => 'https://accounts.google.com',
                'sub' => 'google-user-id',
                'email' => 'admin@gmail.com',
                'email_verified' => 'true',
            ]),
        ]);

        $this->postJson('/api/login/google', ['credential' => 'google-id-token'])
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    private function crearUsuario(string $email): usuario
    {
        $usuario = new usuario;
        $usuario->forceFill([
            'id_usuario' => 501,
            'nombre' => 'Admin',
            'email' => $email,
            'password' => Hash::make('secret-password'),
            'rol' => 'admin',
            'activo' => true,
        ]);
        $usuario->save();

        return $usuario;
    }
}
