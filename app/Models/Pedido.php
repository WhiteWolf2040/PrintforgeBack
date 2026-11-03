<?php
// app/Models/Pedido.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pedido extends Model
{
    protected $table = 'pedidos';
    protected $primaryKey = 'id_pedidos';

    protected $fillable = [
        'cotizacion_id',
        'cliente_id',
        'descripcion',
        'fecha_limite',
        'estado',
        'monto_total',
        'creado_por',
        'folio',
        'notificado_vencimiento'
    ];

    protected $appends = ['anticipo_total', 'saldo_pendiente'];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'cliente_id', 'id_cliente');
    }

    public function cotizacion()
    {
        return $this->belongsTo(Cotizacion::class, 'cotizacion_id', 'id_cotizaciones');
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class, 'pedido_id', 'id_pedidos');
    }

    // Suma de todos los anticipos registrados para este pedido.
    public function getAnticipoTotalAttribute()
    {
        return (float) $this->pagos()->where('tipo', 'anticipo')->sum('monto');
    }

    // Lo que falta por cobrar.
    public function getSaldoPendienteAttribute()
    {
        return (float) $this->monto_total - $this->anticipo_total;
    }

    protected static function booted()
    {
        static::created(function ($pedido) {
            if (empty($pedido->folio)) {
                $pedido->update([
                    'folio' => 'PF-' . str_pad($pedido->id_pedidos, 3, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }
}