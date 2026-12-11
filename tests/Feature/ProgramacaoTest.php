<?php

namespace Tests\Feature;

use App\Models\Atividade;
use App\Models\Edicao;
use App\Models\Local;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgramacaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_programacao_exibe_atividades_e_aplica_filtro_por_tipo(): void
    {
        $edicao = Edicao::create([
            'nome' => 'Semana de Tecnologia',
            'ano' => 2026,
            'data_inicio' => '2026-10-01',
            'data_fim' => '2026-10-03',
            'ativa' => true,
        ]);
        $local = Local::create(['nome' => 'Auditório', 'capacidade' => 100]);

        Atividade::create([
            'edicao_id' => $edicao->id,
            'local_id' => $local->id,
            'titulo' => 'Palestra de teste',
            'descricao' => 'Descrição',
            'tipo' => Atividade::TIPO_PALESTRA,
            'responsavel' => 'Responsável',
            'inicio' => '2026-10-01 10:00:00',
            'duracao_minutos' => 60,
            'capacidade' => 100,
        ]);
        Atividade::create([
            'edicao_id' => $edicao->id,
            'local_id' => $local->id,
            'titulo' => 'Minicurso de teste',
            'descricao' => 'Descrição',
            'tipo' => Atividade::TIPO_MINICURSO,
            'responsavel' => 'Responsável',
            'inicio' => '2026-10-01 11:00:00',
            'duracao_minutos' => 60,
            'capacidade' => 20,
        ]);

        $this->get(route('programacao.index'))
            ->assertOk()
            ->assertSee('Palestra de teste')
            ->assertSee('Minicurso de teste');

        $this->get(route('programacao.index', ['tipo' => Atividade::TIPO_PALESTRA]))
            ->assertOk()
            ->assertSee('Palestra de teste')
            ->assertDontSee('Minicurso de teste');
    }
}
