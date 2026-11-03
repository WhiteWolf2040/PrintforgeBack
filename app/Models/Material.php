<?php
// app/Models/Material.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    protected $table = 'materiales';
    protected $primaryKey = 'id_materiales';

    protected $fillable = [
        'nombre',
        'tipo',
        'color',
        'costo_por_gramo',
        'stock_gramos',
        'peso_rollo_gramos',
        'activo',
    ];

    protected $appends = ['rollos_disponibles', 'valor_inventario'];

    public function getRollosDisponiblesAttribute()
    {
        if (!$this->peso_rollo_gramos || $this->peso_rollo_gramos == 0) return 0;
        return round($this->stock_gramos / $this->peso_rollo_gramos, 2);
    }

    public function getValorInventarioAttribute()
    {
        return round($this->stock_gramos * $this->costo_por_gramo, 2);
    }
}