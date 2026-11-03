<?php
// app/Models/Gasto.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gasto extends Model
{
    protected $table = 'gastos';
    protected $primaryKey = 'id_gastos';
    public $timestamps = false; // la tabla solo tiene created_at, con default en la BD

    protected $fillable = [
        'categoria',
        'descripcion',
        'monto',
        'fecha',
        'registrado_por',
    ];

    public function registrador()
    {
        return $this->belongsTo(usuario::class, 'registrado_por', 'id_usuario');
    }
}