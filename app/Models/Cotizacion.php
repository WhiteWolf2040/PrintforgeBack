<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cotizacion extends Model
{
    protected $table = 'cotizaciones';
    protected $primaryKey = 'id_cotizaciones';

    protected $fillable = [
        'cliente_id',
        'cliente_nombre',
        'cliente_telefono',
        'cliente_email',
        'cliente_notas',
        'material_id',
        'descripcion',
        'tipo',
        'filamento_gramos',
        'filamento_costo_gramo',
        'horas_luz',
        'luz_costo_hora',
        'desgaste_monto',
        'tiempo_diseno_monto',
        'argollas_cantidad',
        'argollas_costo_unitario',
        'nfc_cantidad',
        'nfc_costo_unitario',
        'pintura_cantidad',
        'pintura_costo_unitario',
        'margen_ganancia',
        'reparto_empresa_pct',
        'reparto_dueno_pct',
        'reparto_honorarios_pct',
        'costo_total',
        'precio_venta',
        'utilidad',
        'reparto_empresa_monto',
        'reparto_dueno_monto',
        'reparto_honorarios_monto',
        'modelo_3d_monto',
        'switches_cantidad',
        'switches_costo_unitario',
        'creado_por',
        'tipo_precio',
        'precio_personalizado',
        'precio_final',
        'precio_subtotal',
        'iva_porcentaje',
        'iva_monto',
        'retencion_isr_porcentaje',
        'retencion_isr_monto',
        'tipo_filamento',
        'color_filamento',
        // Mayoreo (NUEVO)
        'piezas_cantidad',
        'descuento_mayoreo_pct',
        'precio_con_descuento',
        'precio_por_pieza',
    ];

    public function creador()
    {
        // usuario.id_usuario, no el "id" por defecto de Laravel
        return $this->belongsTo(usuario::class, 'creado_por', 'id_usuario');
    }

    public function pedido()
    {
        return $this->hasOne(\App\Models\Pedido::class, 'cotizacion_id', 'id_cotizaciones');
    }

    public function cliente()
    {
        return $this->belongsTo(\App\Models\Cliente::class, 'cliente_id', 'id_cliente');
    }

    public function material()
    {
        return $this->belongsTo(Material::class, 'material_id', 'id_materiales');
    }

    public function items()
    {
        return $this->hasMany(CotizacionItem::class, 'cotizacion_id', 'id_cotizaciones');
    }
}