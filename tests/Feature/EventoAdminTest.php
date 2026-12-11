<?php

namespace Tests\Feature;

use App\Models\Atividade;
use App\Models\Edicao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventoAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cadastra_edicao_ativa_local_e_atividade(): void
    {
        $admin = User::factory()->create(['perfil' => User::PERFIL_ADMIN]);
        $this->actingAs($admin);

        $hoje = today()->toDateString();
        $this->get(route('edicoes.create'))->assertOk();
        $this->post(route('edicoes.store'), [
            'nome' => 'Semana de Tecnologia de teste',
            'ano' => today()->year,
            'data_inicio' => $hoje,
            'data_fim' => today()->addDays(2)->toDateString(),
            'descricao' => 'Evento de demonstração',
            'valor_inscricao' => '0.00',
            'inscricao_inicio_fatec' => $hoje,
            'inscricao_fim_fatec' => today()->addDay()->toDateString(),
            'inscricoes_externas_habilitadas' => '1',
            'inscricao_inicio_externo' => $hoje,
            'inscricao_fim_externo' => today()->addDay()->toDateString(),
        ])->assertRedirect();

        $edicao = Edicao::where('nome', 'Semana de Tecnologia de teste')->firstOrFail();
        $this->patch(route('edicoes.ativar', $edicao))
            ->assertRedirect(route('edicoes.show', $edicao));
        $this->assertTrue($edicao->fresh()->estaAtiva());

        $this->post(route('locais.store'), [
            'nome' => 'Auditório de teste',
            'tipo' => 'auditorio',
            'capacidade' => 100,
        ])->assertRedirect(route('locais.index'));

        $localId = \App\Models\Local::where('nome', 'Auditório de teste')->value('id');
        $this->post(route('atividades.store'), [
            'edicao_id' => $edicao->id,
            'local_id' => $localId,
            'titulo' => 'Palestra de teste',
            'descricao' => 'Atividade para demonstrar o cadastro.',
            'tipo' => Atividade::TIPO_PALESTRA,
            'responsavel' => 'Equipe SETec',
            'inicio' => today()->setTime(10, 0)->format('Y-m-d\TH:i'),
            'duracao_minutos' => 60,
            'capacidade' => 80,
        ])->assertRedirect(route('atividades.index'));

        $this->assertDatabaseHas('atividades', [
            'edicao_id' => $edicao->id,
            'local_id' => $localId,
            'titulo' => 'Palestra de teste',
        ]);
        $this->assertDatabaseHas('locais', [
            'nome' => 'Auditório de teste',
            'tipo' => 'auditorio',
        ]);
        $this->get(route('programacao.index'))
            ->assertOk()
            ->assertSee('Palestra de teste');
    }

    public function test_participante_nao_pode_acessar_o_cadastro_administrativo(): void
    {
        $participante = User::factory()->create([
            'perfil' => User::PERFIL_PARTICIPANTE,
        ]);

        $this->actingAs($participante)
            ->get(route('edicoes.index'))
            ->assertForbidden();

        $this->actingAs($participante)
            ->get(route('atividades.create'))
            ->assertForbidden();
    }
}
