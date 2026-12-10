<?php

use App\Http\Controllers\Admin\PresencaAdminController;
use App\Http\Controllers\AtividadeController;
use App\Http\Controllers\EdicaoController;
use App\Http\Controllers\HistoricoCertificadoController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InscricaoAtividadeController;
use App\Http\Controllers\InscricaoController;
use App\Http\Controllers\LocalController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ParticipanteController;
use App\Http\Controllers\PresencaController;
use App\Http\Controllers\ProgramacaoController;
use App\Http\Controllers\RecuperacaoSenhaController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\SpeakerController;
use App\Http\Controllers\ValidacaoCertificadoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotas do projeto integrado (Laravel 12)
|--------------------------------------------------------------------------
| Organização:
|  - públicas: home, programação, validação de certificado;
|  - visitantes: cadastro, login e recuperação de senha;
|  - participantes: perfil, inscrições, presenças e certificados;
|  - administração: edições, locais, atividades, palestrantes,
|    relatórios e controle de presença/QR Code (Equipe 4).
|
*/

// ---------- Área pública ----------
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/programacao', [ProgramacaoController::class, 'index'])->name('programacao.index');
Route::get('/programacao/{atividade}', [ProgramacaoController::class, 'show'])->name('programacao.show');

Route::get('/certificados/validar', [ValidacaoCertificadoController::class, 'index'])->name('certificados.validar');

// ---------- Visitantes (não logados) ----------
Route::middleware('guest')->group(function () {
    Route::get('/cadastro', [ParticipanteController::class, 'create'])->name('participantes.create');
    Route::post('/cadastro', [ParticipanteController::class, 'store'])->name('participantes.store');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');

    Route::get('/esqueci-minha-senha', [RecuperacaoSenhaController::class, 'formularioEsqueci'])->name('password.request');
    Route::post('/esqueci-minha-senha', [RecuperacaoSenhaController::class, 'enviarLink'])->middleware('throttle:3,1')->name('password.email');
    // O nome "password.reset" é exigido pelo e-mail padrão do Laravel.
    Route::get('/redefinir-senha/{token}', [RecuperacaoSenhaController::class, 'formularioRedefinir'])->name('password.reset');
    Route::post('/redefinir-senha', [RecuperacaoSenhaController::class, 'redefinir'])->name('password.update');
});

// ---------- Área exclusiva do participante ----------
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/meu-perfil', [ParticipanteController::class, 'edit'])->name('perfil.edit');
    Route::put('/meu-perfil', [ParticipanteController::class, 'update'])->name('perfil.update');

    // O parâmetro precisa ser informado, pois o plural "inscricoes" não singulariza corretamente.
    Route::resource('inscricoes', InscricaoController::class)
        ->only(['index', 'create', 'store', 'show'])
        ->parameters(['inscricoes' => 'inscricao']);

    Route::delete('/inscricoes/{inscricao}/cancelar', [InscricaoController::class, 'cancelar'])
        ->name('inscricoes.cancelar');

    Route::get('/inscricoes/{inscricao}/atividades', [InscricaoAtividadeController::class, 'edit'])
        ->name('inscricoes.atividades.edit');
    Route::put('/inscricoes/{inscricao}/atividades', [InscricaoAtividadeController::class, 'update'])
        ->name('inscricoes.atividades.update');

    // EQUIPE 4 - check-in por QR Code e histórico de presenças.
    Route::get('/presenca/{token}', [PresencaController::class, 'show'])->name('presencas.checkin');
    Route::post('/presenca/{token}', [PresencaController::class, 'store'])->name('presencas.checkin.store');
    Route::get('/minhas-presencas', [PresencaController::class, 'minhas'])->name('presencas.minhas');

    // EQUIPE 5 - certificados do próprio participante.
    Route::get('/meus-certificados', [HistoricoCertificadoController::class, 'index'])->name('certificados.historico');
    Route::post('/meus-certificados/inscricoes/{inscricao}/emitir', [HistoricoCertificadoController::class, 'emitir'])
        ->name('certificados.historico.emitir');
    Route::get('/meus-certificados/{certificado}/pdf', [HistoricoCertificadoController::class, 'baixar'])
        ->name('certificados.historico.pdf');

    // Mantém compatibilidade com o nome usado pelas telas antigas.
    Route::get('/certificados', [HistoricoCertificadoController::class, 'index'])->name('certificados.index');
});

// ---------- Área administrativa ----------
Route::middleware(['auth', 'admin'])->group(function () {
    // Equipe 1 - edições
    Route::resource('edicoes', EdicaoController::class)
        ->except(['destroy'])
        ->parameters(['edicoes' => 'edicao']);
    Route::patch('/edicoes/{edicao}/ativar', [EdicaoController::class, 'ativar'])->name('edicoes.ativar');
    Route::patch('/edicoes/{edicao}/encerrar', [EdicaoController::class, 'encerrar'])->name('edicoes.encerrar');

    // Equipe 1 - locais e atividades
    Route::resource('locais', LocalController::class)
        ->parameters(['locais' => 'local']);
    Route::resource('atividades', AtividadeController::class)
        ->parameters(['atividades' => 'atividade']);

    // Equipe 1 - palestrantes/instrutores
    Route::resource('speakers', SpeakerController::class)
        ->parameters(['speakers' => 'speaker']);

    // Relatórios administrativos
    Route::get('/relatorios', [RelatorioController::class, 'index'])->name('relatorios.index');
    Route::get('/relatorios/inscricoes', [RelatorioController::class, 'inscricoes'])->name('relatorios.inscricoes');
    Route::get('/relatorios/atividades', [RelatorioController::class, 'atividades'])->name('relatorios.atividades');
    Route::get('/relatorios/presencas', [RelatorioController::class, 'presencas'])->name('relatorios.presencas');
    Route::get('/relatorios/carga-horaria', [RelatorioController::class, 'cargaHoraria'])->name('relatorios.carga-horaria');
    Route::get('/relatorios/certificados', [RelatorioController::class, 'certificados'])->name('relatorios.certificados');
    Route::get('/relatorios/ocupacao', [RelatorioController::class, 'ocupacao'])->name('relatorios.ocupacao');

    // Equipe 4 - controle de presença e QR Code
    Route::get('/admin/presencas', [PresencaAdminController::class, 'index'])->name('admin.presencas.index');
    Route::get('/admin/presencas/{atividade}', [PresencaAdminController::class, 'show'])->name('admin.presencas.show');
    Route::patch('/admin/presencas/{atividade}/{inscricaoAtividade}', [PresencaAdminController::class, 'alternar'])
        ->name('admin.presencas.alternar');
    Route::get('/admin/presencas/{atividade}/qrcode', [PresencaAdminController::class, 'qr'])->name('admin.presencas.qr');
    Route::post('/admin/presencas/{atividade}/qrcode/regenerar', [PresencaAdminController::class, 'regenerar'])
        ->name('admin.presencas.regenerar');
    Route::get('/admin/presencas/{atividade}/csv', [PresencaAdminController::class, 'exportar'])
        ->name('admin.presencas.exportar');
});
