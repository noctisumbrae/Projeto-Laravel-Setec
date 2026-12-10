<?php

use App\Http\Controllers\EdicaoController;
use App\Http\Controllers\InscricaoController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SpeakerController;
use App\Http\Controllers\LocalController;
use App\Http\Controllers\AtividadeController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ParticipanteController;
use App\Http\Controllers\PresencaController;
use App\Http\Controllers\PresencaQrController;
use App\Http\Controllers\RecuperacaoSenhaController;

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

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
    Route::get('/cadastro', [ParticipanteController::class, 'create'])->name('participantes.create');
    Route::post('/cadastro', [ParticipanteController::class, 'store'])->name('participantes.store');

    Route::get('/esqueci-senha', [RecuperacaoSenhaController::class, 'formularioEsqueci'])
        ->name('password.request');
    Route::post('/esqueci-senha', [RecuperacaoSenhaController::class, 'enviarLink'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/redefinir-senha/{token}', [RecuperacaoSenhaController::class, 'formularioRedefinir'])
        ->name('password.reset');
    Route::post('/redefinir-senha', [RecuperacaoSenhaController::class, 'redefinir'])
        ->middleware('throttle:6,1')
        ->name('password.update');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/perfil', [ParticipanteController::class, 'edit'])->name('perfil.edit');
    Route::put('/perfil', [ParticipanteController::class, 'update'])->name('perfil.update');

    Route::get('/presencas/{atividade}/{token}', [PresencaController::class, 'registrarPorQr'])
        ->middleware('throttle:30,1')
        ->name('presencas.qr.registrar');
    Route::get('/atividades/{atividade}/meu-qrcode', [PresencaQrController::class, 'showParticipante'])
        ->name('presencas.qr.participante');

    Route::get('/admin/presencas', [PresencaController::class, 'index'])
        ->name('presencas.index');
    Route::get('/admin/presencas/atividades/{atividade}', [PresencaController::class, 'show'])
        ->name('presencas.show');
    Route::post('/admin/presencas/atividades/{atividade}/manual', [PresencaController::class, 'registrarManual'])
        ->name('presencas.manual');
    Route::post('/admin/presencas/atividades/{atividade}/registrar-qr', [PresencaController::class, 'registrarParticipantePorQr'])
        ->middleware('throttle:30,1')
        ->name('presencas.qr.registrar-participante');
    Route::get('/admin/presencas/atividades/{atividade}/qrcode', [PresencaQrController::class, 'show'])
        ->name('presencas.qrcode');
    Route::get('/admin/presencas/atividades/{atividade}/exportar', [PresencaController::class, 'exportar'])
        ->name('presencas.exportar');
    Route::post('/admin/presencas/atividades/{atividade}/qrcode/regenerar', [PresencaQrController::class, 'regenerar'])
        ->name('presencas.qrcode.regenerar');
});