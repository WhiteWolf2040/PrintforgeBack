<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventoInventario extends Model
{
    protected $table = 'evento_inventario';
    protected $primaryKey = 'id_evento_inventario';

    protected $fillable = [
        'evento_id',
        'cotizacion_id',
        'producto_nombre',
        'cantidad_preparada',
        'cantidad_vendida',
        'costo_unitario',
        'precio_unitario',
    ];

    protected $casts = [
        'cantidad_preparada' => 'integer',
        'cantidad_vendida' => 'integer',
        'costo_unitario' => 'decimal:2',
        'precio_unitario' => 'decimal:2',
    ];

    protected $appends = [
        'cantidad_restante',
        'costo_total',
        'venta_potencial',
        'ingreso_real',
        'ganancia_real',
        'ganancia_potencial',
    ];

    public function evento()
    {
        return $this->belongsTo(Evento::class, 'evento_id', 'id_eventos');
    }

    public function cotizacion()
    {
        return $this->belongsTo(Cotizacion::class, 'cotizacion_id', 'id_cotizaciones');
    }

    public function getCantidadRestanteAttribute(): int
    {
        return $this->cantidad_preparada - $this->cantidad_vendida;
    }

    public function getCostoTotalAttribute(): float
    {
        return round($this->cantidad_preparada * (float) $this->costo_unitario, 2);
    }

    public function getVentaPotencialAttribute(): float
    {
        return round($this->cantidad_preparada * (float) $this->precio_unitario, 2);
    }

    public function getIngresoRealAttribute(): float
    {
        return round($this->cantidad_vendida * (float) $this->precio_unitario, 2);
    }

    public function getGananciaRealAttribute(): float
    {
        return round($this->cantidad_vendida * ((float) $this->precio_unitario - (float) $this->costo_unitario), 2);
    }

    public function getGananciaPotencialAttribute(): float
    {
        return round($this->cantidad_preparada * ((float) $this->precio_unitario - (float) $this->costo_unitario), 2);
    }
}
