<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Evento extends Model
{
    protected $table = 'eventos';
    protected $primaryKey = 'id_eventos';

    protected $fillable = [
        'nombre',
        'fecha',
        'ubicacion',
        'descripcion',
        'estado',
        'creado_por',
    ];

    protected $casts = [
        'fecha' => 'date:Y-m-d',
    ];

    public function inventario()
    {
        return $this->hasMany(EventoInventario::class, 'evento_id', 'id_eventos');
    }

    public function creador()
    {
        return $this->belongsTo(usuario::class, 'creado_por', 'id_usuario');
    }
}
