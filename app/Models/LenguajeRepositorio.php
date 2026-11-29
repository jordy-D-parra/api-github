<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LenguajeRepositorio extends Model
{
    protected $table = 'lenguajes_repositorio';
    protected $fillable = ['repositorio_id', 'nombre', 'porcentaje'];

    public function repositorio(){
        return $this->belongsTo(Repositorio::class); 
    }
}
