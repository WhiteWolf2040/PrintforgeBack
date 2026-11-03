<?php

namespace App\Http\Controllers\Api;

use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\Request;
use App\Models\usuario;
use Illuminate\Support\Facades\Hash;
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

            $usuario = usuario::where('email', $request->email)
                ->where('activo', 1)
                ->first();

            if (!$usuario || !Hash::check($request->password, $usuario->password)) {
                return response()->json([
                    "success" => false,
                    "message" => "Credenciales incorrectas"
                ], 401);
            }

            // ✅ Eliminar tokens anteriores (opcional)
            $usuario->tokens()->delete();

            $token = $usuario->createToken("auth_token")->plainTextToken;

            return response()->json([
                "success" => true,
                "data" => [
                    "token" => $token,
                    "usuario" => [
                        // ✅ Usar id_usuario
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