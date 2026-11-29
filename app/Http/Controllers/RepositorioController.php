<?php

namespace App\Http\Controllers;

use App\Models\Repositorio;

class RepositorioController extends Controller
{
    public function index()
    {
        return Repositorio::with('lenguajes')->get();
    }
}