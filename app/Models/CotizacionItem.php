<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CotizacionItem extends Model
{
    protected $table = 'cotizacion_items';
    protected $primaryKey = 'id_cotizacion_item';

    protected $fillable = [
        'cotizacion_id',
        'descripcion',
        'cantidad',
        'precio_unitario',
        'total',
        'costo_total',
        'precio_subtotal',
        'iva_monto',
        'retencion_isr_monto',
        'utilidad',
    ];

    protected $casts = [
        'cantidad' => 'integer',
        'precio_unitario' => 'decimal:2',
        'total' => 'decimal:2',
        'costo_total' => 'decimal:2',
        'precio_subtotal' => 'decimal:2',
        'iva_monto' => 'decimal:2',
        'retencion_isr_monto' => 'decimal:2',
        'utilidad' => 'decimal:2',
    ];

    public function cotizacion()
    {
        return $this->belongsTo(Cotizacion::class, 'cotizacion_id', 'id_cotizaciones');
    }
}
