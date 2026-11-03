<?php
// app/Models/Pago.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pago extends Model
{
        public $timestamps = false;
    protected $table = 'pagos';
    protected $primaryKey = 'id_pagos';

    protected $fillable = [
        'pedido_id',
        'tipo',
        'monto',
        'fecha',
        'metodo_pago',
        'notas',
        'registrado_por',
    ];

    public function pedido()
    {
        return $this->belongsTo(Pedido::class, 'pedido_id', 'id_pedidos');
    }
}