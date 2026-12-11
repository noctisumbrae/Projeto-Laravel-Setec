<?php

namespace Tests\Feature;

use App\Models\Atividade;
use App\Models\Edicao;
use App\Models\Inscricao;
use App\Models\Local;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InscricaoFluxoParticipanteTest extends TestCase
{
    use RefreshDatabase;

    public function test_participante_cria_inscricao_escolhe_atividade_e_consulta_detalhes(): void
    {
        $hoje = today()->toDateString();
        $edicao = Edicao::create([
            'nome' => 'Semana de Tecnologia',
            'ano' => today()->year,
            'data_inicio' => $hoje,
            'data_fim' => today()->addDays(2)->toDateString(),
            'ativa' => true,
            'inscricoes_externas_habilitadas' => true,
            'inscricao_inicio_externo' => $hoje,
            'inscricao_fim_externo' => today()->addDays(1)->toDateString(),
        ]);
        $local = Local::create(['nome' => 'Auditório', 'capacidade' => 100]);
        $atividade = Atividade::create([
            'edicao_id' => $edicao->id,
            'local_id' => $local->id,
            'titulo' => 'Palestra de teste',
            'descricao' => 'Descrição',
            'tipo' => Atividade::TIPO_PALESTRA,
            'responsavel' => 'Responsável',
            'inicio' => today()->setTime(10, 0),
            'duracao_minutos' => 60,
            'capacidade' => 100,
        ]);
        $participante = User::factory()->create([
            'tipo_participante' => User::TIPO_EXTERNO,
            'perfil' => User::PERFIL_PARTICIPANTE,
        ]);

        $this->actingAs($participante)
            ->get(route('inscricoes.create'))
            ->assertOk()
            ->assertSee('Continuar');

        $response = $this->post(route('inscricoes.store'));
        $inscricao = Inscricao::firstOrFail();
        $response->assertRedirect(route('inscricoes.atividades.edit', $inscricao));

        $this->get(route('inscricoes.atividades.edit', $inscricao))
            ->assertOk()
            ->assertSee('Palestra de teste');

        $this->put(route('inscricoes.atividades.update', $inscricao), [
            'atividades' => [$atividade->id],
        ])->assertRedirect(route('inscricoes.show', $inscricao));

        $this->get(route('inscricoes.index'))
            ->assertOk()
            ->assertSee('Semana de Tecnologia');
        $this->get(route('inscricoes.show', $inscricao))
            ->assertOk()
            ->assertSee('Palestra de teste')
            ->assertSee('Selecionada (sem vaga garantida)');
    }
}
