<?php

namespace Tests\Feature;

use App\Models\Atividade;
use App\Models\Edicao;
use App\Models\Inscricao;
use App\Models\Local;
use App\Models\User;
use App\Services\PresencaQrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PresencaQrFluxoTest extends TestCase
{
    use RefreshDatabase;

    public function test_aluno_registra_qr_rotativo_e_admin_confere_presenca(): void
    {
        $this->travelTo(now()->startOfMinute()->addSeconds(10));
        $edicao = Edicao::create([
            'nome' => 'Semana de Tecnologia',
            'ano' => today()->year,
            'data_inicio' => today()->toDateString(),
            'data_fim' => today()->addDay()->toDateString(),
            'ativa' => true,
        ]);
        $local = Local::create(['nome' => 'Auditório', 'capacidade' => 100]);
        $atividade = Atividade::create([
            'edicao_id' => $edicao->id,
            'local_id' => $local->id,
            'titulo' => 'Palestra com QR rotativo',
            'descricao' => 'Demonstração de presença.',
            'tipo' => Atividade::TIPO_PALESTRA,
            'responsavel' => 'Equipe SETec',
            'inicio' => now()->setTime(10, 0),
            'duracao_minutos' => 60,
            'capacidade' => 100,
        ]);

        $aluno = User::factory()->create([
            'email' => 'aluno.qr@example.test',
            'password' => 'senha-de-teste',
            'tipo_participante' => User::TIPO_ALUNO,
            'perfil' => User::PERFIL_PARTICIPANTE,
        ]);
        $admin = User::factory()->create(['perfil' => User::PERFIL_ADMIN]);
        $inscricao = Inscricao::create([
            'user_id' => $aluno->id,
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

        $urlQrCompartilhado = app(PresencaQrCodeService::class)->url($atividade);
        $this->get($urlQrCompartilhado)
            ->assertRedirect(route('login'));
        $this->post(route('login.store'), [
            'email' => $aluno->email,
            'password' => 'senha-de-teste',
        ])->assertRedirect($urlQrCompartilhado);

        $this->actingAs($aluno)
            ->get(route('programacao.show', $atividade))
            ->assertOk()
            ->assertSee('Meu QR de presença');
        $this->get(route('presencas.qr.participante', $atividade))
            ->assertOk()
            ->assertSee('QR individual de presença');

        $this->get($urlQrCompartilhado)
            ->assertRedirect()
            ->assertSessionHas('success', 'Presença registrada com sucesso!');

        $this->assertDatabaseHas('presencas', [
            'inscricao_atividade_id' => $vinculoId,
            'inscricao_id' => $inscricao->id,
            'atividade_id' => $atividade->id,
            'user_id' => $aluno->id,
            'presente' => true,
            'tipo' => 'qr',
        ]);

        $this->actingAs($admin)
            ->get(route('presencas.show', $atividade))
            ->assertOk()
            ->assertSee('Presentes (1)')
            ->assertSee($aluno->name);
    }
}
