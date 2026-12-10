<?php

namespace Tests\Feature;

use App\Models\Edicao;
use App\Models\Local;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * EQUIPE 1 / EQUIPE 4 - cadastro de atividades com edição, local e horário.
 *
 * Versão adaptada ao schema integrado em português (inicio/duracao_minutos)
 * e ao middleware de administração do projeto.
 */
class AtividadeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cadastra_atividade_com_edicao_e_horario(): void
    {
        $admin = User::factory()->create(['perfil' => User::PERFIL_ADMIN]);

        $edicao = Edicao::create([
            'nome' => 'Semana de Tecnologia',
            'ano' => 2027,
            'data_inicio' => '2027-11-20',
            'data_fim' => '2027-11-25',
            'status' => Edicao::PLANEJADA,
        ]);

        $local = Local::create([
            'nome' => 'Auditório',
            'tipo' => 'auditorio',
            'capacidade' => 100,
        ]);

        $response = $this->actingAs($admin)->post(route('atividades.store'), [
            'edicao_id' => $edicao->id,
            'titulo' => 'Palestra de teste',
            'descricao' => 'Descrição da atividade.',
            'tipo' => 'palestra',
            'responsavel' => 'Responsável',
            'inicio' => '2027-11-23 09:30:00',
            'duracao_minutos' => 90,
            'capacidade' => 40,
            'local_id' => $local->id,
        ]);

        $response->assertRedirect(route('atividades.index'));

        $this->assertDatabaseHas('atividades', [
            'edicao_id' => $edicao->id,
            'local_id' => $local->id,
            'titulo' => 'Palestra de teste',
            'inicio' => '2027-11-23 09:30:00',
            'duracao_minutos' => 90,
        ]);
    }

    public function test_participante_nao_pode_cadastrar_atividade(): void
    {
        $participante = User::factory()->create(['perfil' => User::PERFIL_PARTICIPANTE]);

        $this->actingAs($participante)
            ->get(route('atividades.create'))
            ->assertForbidden();
    }
}
