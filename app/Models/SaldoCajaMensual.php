<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaldoCajaMensual extends Model
{
    protected $table = 'saldos_caja_mensuales';

    protected $fillable = [
        'mes',
        'saldo_inicial',
    ];

    protected $casts = [
        'saldo_inicial' => 'decimal:2',
    ];
}
