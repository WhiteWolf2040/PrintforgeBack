<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class usuario extends Authenticatable
{
    use HasApiTokens, HasFactory;


    protected $table = 'usuario';
    
  
    protected $primaryKey = 'id_usuario';

    protected $fillable = [
        'nombre', 
        'email', 
        'password', 
        'rol', 
        'activo',
     'telefono_whatsapp',      // NUEVO
    'whatsapp_apikey',        // NUEVO
    'notif_email_activa',     // NUEVO
    'notif_whatsapp_activa',  // NUEVO
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'activo' => 'boolean',
    ];
}