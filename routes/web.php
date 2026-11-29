<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RepositorioController;

Route::get('/repos', [RepositorioController::class, 'index']);