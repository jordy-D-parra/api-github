<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\LenguajeRepositorio;

class Repositorio extends Model
{
    protected $table = 'repositorios';
    protected $fillable = ['github_id' , 'nombre' , 'url' , 'descripcion' , 'estrellas' , 'lenguaje_principal'];

    public function lenguajes(){
        return $this->hasMany(LenguajeRepositorio::class);
    }
}


