<?php

use App\Http\Controllers\Public\HomeController;
use Illuminate\Support\Facades\Route;

/*
| Web pública del grupo (sin autenticación).
| La portada vive en '/'; la galería ('/galeria') y la historia ('/historia')
| se registran en routes/features/photos.php y comparten el mismo layout público.
*/

Route::get('/', HomeController::class)->name('home');

// Borrador de la portada con el tratamiento editorial. No indexable; se
// mantiene aparte hasta decidir si sustituye a la portada actual.
Route::get('/portada-nueva', [HomeController::class, 'preview'])->name('home.preview');

// Borrador híbrido: estética editorial sobre la estructura de la portada
// actual. También fuera del índice mientras se decide.
Route::get('/portada-hibrida', [HomeController::class, 'hybrid'])->name('home.hybrid');
