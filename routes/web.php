<?php

use App\Http\Controllers\EdicaoController;
use App\Http\Controllers\InscricaoController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SpeakerController;
use App\Http\Controllers\LocalController;
use App\Http\Controllers\AtividadeController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PresencaController;
use App\Http\Controllers\PresencaQrController;

Route::get('/', function () {
    return view('home');
})->name('home');

Route::resource('edicoes', EdicaoController::class)
    ->parameters(['edicoes' => 'edicao'])
    ->except(['destroy']);

Route::patch('edicoes/{edicao}/ativar', [EdicaoController::class, 'ativar'])->name('edicoes.ativar');
Route::patch('edicoes/{edicao}/encerrar', [EdicaoController::class, 'encerrar'])->name('edicoes.encerrar');
Route::resource('locais', LocalController::class)
    ->parameters(['locais' => 'local']);
Route::resource('atividades', AtividadeController::class)
    ->parameters(['atividades' => 'atividade']);
Route::resource('speakers', SpeakerController::class);

Route::resource('inscricoes', InscricaoController::class)
    ->parameters(['inscricoes' => 'inscricao']);

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/presencas/{token}', [PresencaController::class, 'registrarPorQr'])
        ->name('presencas.qr.registrar');

    Route::get('/admin/presencas', [PresencaController::class, 'index'])
        ->name('presencas.index');
    Route::get('/admin/presencas/atividades/{atividade}', [PresencaController::class, 'show'])
        ->name('presencas.show');
    Route::post('/admin/presencas/atividades/{atividade}/manual', [PresencaController::class, 'registrarManual'])
        ->name('presencas.manual');
    Route::get('/admin/presencas/atividades/{atividade}/qrcode', [PresencaQrController::class, 'show'])
        ->name('presencas.qrcode');
    Route::get('/admin/presencas/atividades/{atividade}/exportar', [PresencaController::class, 'exportar'])
        ->name('presencas.exportar');
    Route::post('/admin/presencas/atividades/{atividade}/qrcode/regenerar', [PresencaQrController::class, 'regenerar'])
        ->name('presencas.qrcode.regenerar');
});