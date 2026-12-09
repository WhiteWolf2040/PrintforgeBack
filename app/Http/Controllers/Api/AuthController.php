<?php

namespace App\Http\Controllers\Api;

use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\Request;
use App\Models\usuario;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Validation\ValidationException;

class AuthController extends BaseController
{
    public function login(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'password' => 'required'
            ]);

            $email = strtolower(trim($request->email));
            if (!str_ends_with($email, '@gmail.com')) {
                return response()->json([
                    "success" => false,
                    "message" => "Inicia sesión con una cuenta @gmail.com."
                ], 422);
            }

            $usuario = usuario::whereRaw('LOWER(email) = ?', [$email])
                ->where('activo', 1)
                ->first();

            if (!$usuario || !Hash::check($request->password, $usuario->password)) {
                return response()->json([
                    "success" => false,
                    "message" => "No tienes acceso a esta aplicación o las credenciales son incorrectas."
                ], 401);
            }

            return $this->crearRespuestaInicioSesion($usuario);

        } catch (ValidationException $e) {
            return response()->json([
                "success" => false,
                "message" => "Error de validación",
                "errors" => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "Error en el servidor: " . $e->getMessage()
            ], 500);
        }
    }

    public function loginConGoogle(Request $request)
    {
        $validated = $request->validate([
            'credential' => 'required|string|max:8192',
        ]);
        $clientId = config('services.google.client_id');

        if (!$clientId) {
            return response()->json([
                'success' => false,
                'message' => 'El inicio con Google no está configurado en el servidor.',
            ], 503);
        }

        try {
            $googleResponse = Http::acceptJson()
                ->timeout(5)
                ->get('https://oauth2.googleapis.com/tokeninfo', [
                    'id_token' => $validated['credential'],
                ]);
        } catch (ConnectionException) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo verificar la cuenta con Google. Inténtalo de nuevo.',
            ], 503);
        }

        if (!$googleResponse->successful()) {
            return response()->json([
                'success' => false,
                'message' => 'La credencial de Google no es válida.',
            ], 401);
        }

        $identity = $googleResponse->json();
        $email = strtolower(trim((string) ($identity['email'] ?? '')));
        $verified = filter_var($identity['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $issuerValid = in_array($identity['iss'] ?? '', [
            'accounts.google.com',
            'https://accounts.google.com',
        ], true);

        if (
            !hash_equals($clientId, (string) ($identity['aud'] ?? ''))
            || !$issuerValid
            || empty($identity['sub'])
            || !$verified
            || !str_ends_with($email, '@gmail.com')
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Usa una cuenta Gmail verificada para iniciar sesión.',
            ], 401);
        }

        $usuario = usuario::whereRaw('LOWER(email) = ?', [$email])
            ->where('activo', 1)
            ->first();

        if (!$usuario) {
            return response()->json([
                'success' => false,
                'message' => 'Esta cuenta Gmail no tiene acceso. No se crean cuentas desde el inicio de sesión.',
            ], 403);
        }

        return $this->crearRespuestaInicioSesion($usuario);
    }

    private function crearRespuestaInicioSesion(usuario $usuario)
    {
        $usuario->tokens()->delete();
        $token = $usuario->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $token,
                'usuario' => [
                    'id' => $usuario->id_usuario,
                    'nombre' => $usuario->nombre,
                    'email' => $usuario->email,
                    'rol' => $usuario->rol,
                    'telefono_whatsapp' => $usuario->telefono_whatsapp,
                    'whatsapp_apikey' => $usuario->whatsapp_apikey,
                    'notif_email_activa' => (bool) $usuario->notif_email_activa,
                    'notif_whatsapp_activa' => (bool) $usuario->notif_whatsapp_activa,
                ],
            ],
        ]);
    }

   public function user(Request $request)
    {
        $usuario = $request->user();

        return response()->json([
            "success" => true,
            "data" => [
                "usuario" => [
                    "id"     => $usuario->id_usuario,
                    "nombre" => $usuario->nombre,
                    "email"  => $usuario->email,
                    "rol"    => $usuario->rol,
                    "telefono_whatsapp"     => $usuario->telefono_whatsapp,      // NUEVO
                    "whatsapp_apikey"       => $usuario->whatsapp_apikey,        // NUEVO
                    "notif_email_activa"    => (bool) $usuario->notif_email_activa,    // NUEVO
                    "notif_whatsapp_activa" => (bool) $usuario->notif_whatsapp_activa, // NUEVO
                ]
            ]
        ]);
    }

    public function logout(Request $request)
    {
        try {
            $request->user()->currentAccessToken()->delete();

            return response()->json([
                "success" => true,
                "message" => "Sesión cerrada exitosamente"
            ]);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "Error al cerrar sesión"
            ], 500);
        }
    }

    public function actualizarNotificaciones(Request $request)
{
    $usuario = $request->user();

    $validado = $request->validate([
        'telefono_whatsapp'      => 'nullable|string|max:20',
        'whatsapp_apikey'        => 'nullable|string|max:20',
        'notif_email_activa'     => 'required|boolean',
        'notif_whatsapp_activa'  => 'required|boolean',
    ]);

    // No permitir activar WhatsApp sin haber configurado teléfono + apikey.
    if ($validado['notif_whatsapp_activa'] && (empty($validado['telefono_whatsapp']) || empty($validado['whatsapp_apikey']))) {
        return response()->json([
            "success" => false,
            "message" => "Para activar WhatsApp, primero configura tu teléfono y tu apikey de CallMeBot.",
        ], 422);
    }

    $usuario->update($validado);

    return response()->json(["success" => true, "data" => $usuario]);
}
}