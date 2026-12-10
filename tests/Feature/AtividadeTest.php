<?php

namespace Tests\Feature;

use App\Models\Edicao;
use App\Models\Local;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AtividadeTest extends TestCase
{
    use RefreshDatabase;

    public function test_formulario_de_atividade_disponibiliza_os_tres_turnos(): void
    {
        $this->get(route('atividades.create'))
            ->assertOk()
            ->assertSee('Nenhuma edição anual cadastrada.')
            ->assertSee('<option value="manha"', false)
            ->assertSee('<option value="tarde"', false)
            ->assertSee('<option value="noite"', false);
    }

    public function test_admin_form_data_creates_an_activity_with_its_edition_and_schedule(): void
    {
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

        $response = $this->post(route('atividades.store'), [
            'edicao_id' => $edicao->id,
            'titulo' => 'Palestra de teste',
            'descricao' => 'Descrição da atividade.',
            'tipo' => 'palestra',
            'turno' => 'manha',
            'responsavel' => 'Responsável',
            'data' => '2027-11-23',
            'horario' => '09:30',
            'duracao' => 90,
            'capacidade' => 40,
            'local_id' => $local->id,
            'presenca_inicio' => '2027-11-23T09:30',
            'presenca_fim' => '2027-11-23T11:00',
        ]);

        $response->assertRedirect(route('atividades.index'));

        $this->assertDatabaseHas('atividades', [
            'edicao_id' => $edicao->id,
            'local_id' => $local->id,
            'titulo' => 'Palestra de teste',
            'turno' => 'manha',
            'inicio' => '2027-11-23 09:30:00',
            'duracao_minutos' => 90,
            'presenca_inicio' => '2027-11-23 09:30:00',
        ]);
    }
}
