<?php

namespace App\Http\Controllers\Api;

use Illuminate\Routing\Controller as BaseController;
use App\Models\Cliente;
use Illuminate\Http\Request;

class ClienteController extends BaseController
{
    /*
    ===============================
    LISTAR
    ===============================
    */
    public function index()
    {
        $clientes = Cliente::orderBy('nombre')->get();

        return response()->json([
            "success" => true,
            "data" => $clientes
        ]);
    }

    /*
    ===============================
    CREAR
    ===============================
    */
    public function store(Request $request)
    {
        $validado = $request->validate([
            'nombre'   => 'required|string|max:150',
            'telefono' => 'nullable|string|max:30',
            'email'    => 'nullable|email|max:150',
            'notas'    => 'nullable|string|max:500',
        ]);

        $cliente = Cliente::create($validado);

        return response()->json([
            "success" => true,
            "data" => $cliente
        ], 201);
    }

    /*
    ===============================
    EDITAR
    ===============================
    */
    public function update(Request $request, $id)
    {
        $cliente = Cliente::findOrFail($id);

        $validado = $request->validate([
            'nombre'   => 'required|string|max:150',
            'telefono' => 'nullable|string|max:30',
            'email'    => 'nullable|email|max:150',
            'notas'    => 'nullable|string|max:500',
        ]);

        $cliente->update($validado);

        return response()->json([
            "success" => true,
            "data" => $cliente
        ]);
    }

    /*
    ===============================
    ELIMINAR
    ===============================
    */
    public function destroy($id)
    {
        $cliente = Cliente::findOrFail($id);
        $cliente->delete();

        return response()->json([
            "success" => true,
            "message" => "Cliente eliminado"
        ]);
    }

    
}