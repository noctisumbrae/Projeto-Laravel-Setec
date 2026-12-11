<?php

namespace Tests\Feature;

use App\Models\Atividade;
use App\Models\Edicao;
use App\Models\Inscricao;
use App\Models\Local;
use App\Models\User;
use App\Services\EmissorCertificados;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PresencaCertificadoCompatibilidadeTest extends TestCase
{
    use RefreshDatabase;

    public function test_presenca_registrada_continua_valida_para_emissao_de_certificado(): void
    {
        $edicao = Edicao::create([
            'nome' => 'Semana de Tecnologia',
            'ano' => 2026,
            'data_inicio' => '2026-10-01',
            'data_fim' => '2026-10-03',
            'ativa' => true,
        ]);
        $local = Local::create(['nome' => 'Auditório', 'capacidade' => 100]);
        $atividade = Atividade::create([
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

        $participante = User::factory()->create();
        $admin = User::factory()->create(['perfil' => User::PERFIL_ADMIN]);
        $inscricao = Inscricao::create([
            'user_id' => $participante->id,
            'edicao_id' => $edicao->id,
            'status' => Inscricao::CONFIRMADA,
        ]);
        $inscricao->atividades()->attach($atividade->id, [
            'status' => Inscricao::ATIVIDADE_CONFIRMADA,
        ]);
        $vinculoId = DB::table('inscricao_atividade')
            ->where('inscricao_id', $inscricao->id)
            ->where('atividade_id', $atividade->id)
            ->value('id');

        $this->actingAs($admin)->post(route('presencas.manual', $atividade), [
            'user_id' => $participante->id,
            'justificativa' => 'Participante ficou sem conexão.',
        ])->assertRedirect();

        $this->assertDatabaseHas('presencas', [
            'inscricao_atividade_id' => $vinculoId,
            'presente' => true,
            'atividade_id' => $atividade->id,
            'user_id' => $participante->id,
        ]);

        $certificado = app(EmissorCertificados::class)->emitir($inscricao->id);

        $this->assertSame(60, (int) $certificado->carga_horaria_minutos);
    }
}
