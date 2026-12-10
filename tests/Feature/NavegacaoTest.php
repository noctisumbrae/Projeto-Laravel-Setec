<?php

namespace Tests\Feature;

use App\Models\Atividade;
use App\Models\Edicao;
use App\Models\Inscricao;
use App\Models\Local;
use App\Models\User;
use Database\Seeders\Equipe2DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Verificação rápida de todas as telas principais, para garantir que nenhuma
 * view/rota quebrou após a integração das equipes.
 */
class NavegacaoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(Equipe2DemoSeeder::class);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@fatec.test')->firstOrFail();
    }

    public function test_paginas_publicas(): void
    {
        $atividade = Atividade::firstOrFail();

        $this->get('/')->assertOk();
        $this->get(route('programacao.index'))->assertOk();
        $this->get(route('programacao.show', $atividade))->assertOk();
        $this->get(route('certificados.validar'))->assertOk();
    }

    public function test_paginas_de_visitante(): void
    {
        $this->get(route('login'))->assertOk();
        $this->get(route('participantes.create'))->assertOk();
        $this->get(route('password.request'))->assertOk();
        $this->get(route('password.reset', 'token-de-teste'))->assertOk();
    }

    public function test_paginas_do_participante(): void
    {
        $aluno = User::where('email', 'aluno@fatec.test')->firstOrFail();
        $edicao = Edicao::firstOrFail();

        $this->actingAs($aluno)->get(route('inscricoes.index'))->assertOk();
        $this->actingAs($aluno)->get(route('inscricoes.create'))->assertOk();

        $inscricao = Inscricao::create([
            'user_id' => $aluno->id,
            'edicao_id' => $edicao->id,
            'status' => Inscricao::PENDENTE,
        ]);

        $this->actingAs($aluno)->get(route('inscricoes.show', $inscricao))->assertOk();
        $this->actingAs($aluno)->get(route('inscricoes.atividades.edit', $inscricao))->assertOk();
        $this->actingAs($aluno)->get(route('perfil.edit'))->assertOk();
        $this->actingAs($aluno)->get(route('presencas.minhas'))->assertOk();
        $this->actingAs($aluno)->get(route('certificados.historico'))->assertOk();
    }

    public function test_paginas_administrativas(): void
    {
        $admin = $this->admin();
        $edicao = Edicao::firstOrFail();
        $local = Local::firstOrFail();
        $atividade = Atividade::firstOrFail();

        $this->actingAs($admin)->get(route('edicoes.index'))->assertOk();
        $this->actingAs($admin)->get(route('edicoes.create'))->assertOk();
        $this->actingAs($admin)->get(route('edicoes.show', $edicao))->assertOk();
        $this->actingAs($admin)->get(route('edicoes.edit', $edicao))->assertOk();

        $this->actingAs($admin)->get(route('locais.index'))->assertOk();
        $this->actingAs($admin)->get(route('locais.create'))->assertOk();
        $this->actingAs($admin)->get(route('locais.show', $local))->assertOk();
        $this->actingAs($admin)->get(route('locais.edit', $local))->assertOk();

        $this->actingAs($admin)->get(route('atividades.index'))->assertOk();
        $this->actingAs($admin)->get(route('atividades.create'))->assertOk();
        $this->actingAs($admin)->get(route('atividades.show', $atividade))->assertOk();
        $this->actingAs($admin)->get(route('atividades.edit', $atividade))->assertOk();

        $this->actingAs($admin)->get(route('speakers.index'))->assertOk();
        $this->actingAs($admin)->get(route('speakers.create'))->assertOk();

        $this->actingAs($admin)->get(route('admin.presencas.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.presencas.show', $atividade))->assertOk();
        $this->actingAs($admin)->get(route('admin.presencas.qr', $atividade))->assertOk();
        $this->actingAs($admin)->get(route('admin.presencas.exportar', $atividade))->assertOk();
    }

    public function test_relatorios(): void
    {
        $admin = $this->admin();

        foreach ([
            'relatorios.index',
            'relatorios.inscricoes',
            'relatorios.atividades',
            'relatorios.presencas',
            'relatorios.carga-horaria',
            'relatorios.certificados',
            'relatorios.ocupacao',
        ] as $nome) {
            $this->actingAs($admin)->get(route($nome))->assertOk();
        }
    }
}
