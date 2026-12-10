<?php

namespace Tests\Feature;

use App\Models\Atividade;
use App\Models\Edicao;
use App\Models\Inscricao;
use App\Models\Local;
use App\Models\Presenca;
use App\Models\User;
use App\Services\PresencaQrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PresencaTest extends TestCase
{
    use RefreshDatabase;

    private function criarCenario(): array
    {
        $edicao = Edicao::create([
            'nome' => 'Semana de Tecnologia',
            'ano' => 2026,
            'data_inicio' => '2026-10-01',
            'data_fim' => '2026-10-03',
            'status' => Edicao::ATIVA,
        ]);

        $local = Local::create([
            'nome' => 'Auditório',
            'tipo' => 'auditorio',
            'capacidade' => 100,
        ]);

        $atividade = Atividade::create([
            'edicao_id' => $edicao->id,
            'local_id' => $local->id,
            'titulo' => 'Palestra de teste',
            'descricao' => 'Descrição',
            'tipo' => Atividade::TIPO_PALESTRA,
            'responsavel' => 'Responsável',
            'inicio' => '2026-10-01 10:00:00',
            'duracao_minutos' => 60,
            'data' => '2026-10-01',
            'horario' => '10:00',
            'duracao' => 60,
            'capacidade' => 100,
            'qr_token' => 'token-presenca',
        ]);

        $participante = User::factory()->create([
            'perfil' => User::PERFIL_PARTICIPANTE,
        ]);

        $inscricao = Inscricao::create([
            'user_id' => $participante->id,
            'edicao_id' => $edicao->id,
            'status' => Inscricao::CONFIRMADA,
        ]);

        $inscricao->atividades()->attach($atividade->id, [
            'status' => Inscricao::ATIVIDADE_CONFIRMADA,
        ]);

        return [$atividade, $participante, $inscricao];
    }

    public function test_participante_pode_registrar_presenca_por_qr(): void
    {
        [$atividade, $participante] = $this->criarCenario();
        $token = app(PresencaQrCodeService::class)->token($atividade);

        $response = $this->actingAs($participante)
            ->get(route('presencas.qr.registrar', [
                'atividade' => $atividade,
                'token' => $token,
            ]));

        $response->assertRedirect();
        $this->assertDatabaseHas('presencas', [
            'atividade_id' => $atividade->id,
            'user_id' => $participante->id,
            'tipo' => 'qr',
        ]);
    }

    public function test_presenca_por_qr_nao_pode_ser_duplicada(): void
    {
        [$atividade, $participante] = $this->criarCenario();
        $token = app(PresencaQrCodeService::class)->token($atividade);

        $this->actingAs($participante)
            ->get(route('presencas.qr.registrar', [
                'atividade' => $atividade,
                'token' => $token,
            ]));

        $response = $this->actingAs($participante)
            ->get(route('presencas.qr.registrar', [
                'atividade' => $atividade,
                'token' => $token,
            ]));

        $response->assertRedirect();
        $this->assertSame(1, Presenca::where('atividade_id', $atividade->id)
            ->where('user_id', $participante->id)
            ->count());
    }

    public function test_inscricao_nao_confirmada_nao_pode_registrar_presenca(): void
    {
        [$atividade, $participante, $inscricao] = $this->criarCenario();
        $inscricao->update(['status' => Inscricao::PENDENTE]);
        $token = app(PresencaQrCodeService::class)->token($atividade);

        $response = $this->actingAs($participante)
            ->get(route('presencas.qr.registrar', [
                'atividade' => $atividade,
                'token' => $token,
            ]));

        $response->assertRedirect();
        $this->assertDatabaseMissing('presencas', [
            'atividade_id' => $atividade->id,
            'user_id' => $participante->id,
        ]);
    }

    public function test_admin_pode_registrar_presenca_manual(): void
    {
        [$atividade, $participante] = $this->criarCenario();
        $admin = User::factory()->create(['perfil' => User::PERFIL_ADMIN]);

        $response = $this->actingAs($admin)
            ->post(route('presencas.manual', $atividade), [
                'user_id' => $participante->id,
                'justificativa' => 'Participante ficou sem conexão.',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('presencas', [
            'atividade_id' => $atividade->id,
            'user_id' => $participante->id,
            'tipo' => 'manual',
            'corrigida_por' => $admin->id,
        ]);
    }

    public function test_participante_nao_pode_registrar_presenca_manual(): void
    {
        [$atividade, $participante] = $this->criarCenario();

        $response = $this->actingAs($participante)
            ->post(route('presencas.manual', $atividade), [
                'user_id' => $participante->id,
                'justificativa' => 'Tentativa indevida.',
            ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('presencas', [
            'atividade_id' => $atividade->id,
            'user_id' => $participante->id,
        ]);
    }

    public function test_menu_mostra_presencas_apenas_para_admin(): void
    {
        [$atividade, $participante] = $this->criarCenario();
        $admin = User::factory()->create(['perfil' => User::PERFIL_ADMIN]);

        $this->actingAs($admin)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Presenças');

        $this->actingAs($participante)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('Presenças');
    }

    public function test_qr_respeita_periodo_de_presenca(): void
    {
        [$atividade, $participante] = $this->criarCenario();
        $atividade->update([
            'presenca_inicio' => now()->addHour(),
            'presenca_fim' => now()->addHours(2),
        ]);
        $token = app(PresencaQrCodeService::class)->token($atividade);

        $response = $this->actingAs($participante)
            ->get(route('presencas.qr.registrar', [
                'atividade' => $atividade,
                'token' => $token,
            ]));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('presencas', [
            'atividade_id' => $atividade->id,
            'user_id' => $participante->id,
        ]);
    }

    public function test_admin_pode_exportar_presencas_em_csv(): void
    {
        [$atividade, $participante] = $this->criarCenario();
        $admin = User::factory()->create(['perfil' => User::PERFIL_ADMIN]);

        Presenca::create([
            'inscricao_id' => Inscricao::where('user_id', $participante->id)->first()->id,
            'atividade_id' => $atividade->id,
            'user_id' => $participante->id,
            'registrada_em' => now(),
            'tipo' => 'qr',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('presencas.exportar', $atividade));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $response->streamedContent();
        $this->assertStringContainsString('Nome', $content);
        $this->assertStringContainsString('E-mail', $content);
    }

    public function test_qr_muda_a_cada_60_segundos_e_o_anterior_expira(): void
    {
        [$atividade] = $this->criarCenario();
        $service = app(PresencaQrCodeService::class);
        $instante = Carbon::parse('2026-12-10 12:00:00');
        $tokenAtual = $service->token($atividade, $instante);
        $tokenSeguinte = $service->token($atividade, $instante->copy()->addSeconds(60));

        $this->assertNotSame($tokenAtual, $tokenSeguinte);
        $this->assertTrue($service->isValid($atividade, $tokenAtual, $instante));
        $this->assertFalse($service->isValid($atividade, $tokenAtual, $instante->copy()->addSeconds(60)));
    }

    public function test_qr_individual_identifica_o_aluno_e_expira_em_60_segundos(): void
    {
        [$atividade, $participante] = $this->criarCenario();
        $outroParticipante = User::factory()->create(['perfil' => User::PERFIL_PARTICIPANTE]);
        $service = app(PresencaQrCodeService::class);
        $instante = Carbon::parse('2026-12-10 12:00:00');
        $token = $service->tokenForParticipant($atividade, $participante, $instante);
        $tokenDoOutro = $service->tokenForParticipant($atividade, $outroParticipante, $instante);

        $this->assertNotSame($token, $tokenDoOutro);
        $this->assertSame(
            $participante->id,
            $service->participantIdFromToken($atividade, $token, $instante)
        );
        $this->assertNull(
            $service->participantIdFromToken($atividade, $token, $instante->copy()->addSeconds(60))
        );
    }

    public function test_aluno_confirmado_acessa_seu_qr_individual(): void
    {
        [$atividade, $participante] = $this->criarCenario();

        $this->actingAs($participante)
            ->get(route('atividades.show', $atividade))
            ->assertOk()
            ->assertSee(route('presencas.qr.participante', $atividade), false);

        $this->actingAs($participante)
            ->get(route('presencas.qr.participante', $atividade))
            ->assertOk()
            ->assertSee('Meu QR de presença')
            ->assertSee('atualiza automaticamente a cada 60 segundos');
    }

    public function test_aluno_nao_confirmado_na_atividade_nao_acessa_qr_individual(): void
    {
        [$atividade, $participante, $inscricao] = $this->criarCenario();
        $inscricao->atividades()->updateExistingPivot($atividade->id, [
            'status' => Inscricao::ATIVIDADE_SELECIONADA,
        ]);

        $this->actingAs($participante)
            ->get(route('presencas.qr.participante', $atividade))
            ->assertForbidden();
    }

    public function test_admin_registra_presenca_com_qr_individual_do_aluno(): void
    {
        [$atividade, $participante] = $this->criarCenario();
        $admin = User::factory()->create(['perfil' => User::PERFIL_ADMIN]);
        $token = app(PresencaQrCodeService::class)->tokenForParticipant($atividade, $participante);

        $this->actingAs($admin)
            ->post(route('presencas.qr.registrar-participante', $atividade), ['token' => $token])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('presencas', [
            'atividade_id' => $atividade->id,
            'user_id' => $participante->id,
            'tipo' => 'qr',
        ]);
    }

    public function test_tela_de_presencas_exibe_leitor_de_qr_para_admin(): void
    {
        [$atividade] = $this->criarCenario();
        $admin = User::factory()->create(['perfil' => User::PERFIL_ADMIN]);

        $this->actingAs($admin)
            ->get(route('presencas.show', $atividade))
            ->assertOk()
            ->assertSee('Registrar presença pelo QR individual do aluno')
            ->assertSee('Ler QR com a câmera')
            ->assertSee(route('presencas.qr.registrar-participante', $atividade), false);
    }

    public function test_participante_nao_pode_usar_rota_administrativa_de_leitura_de_qr(): void
    {
        [$atividade, $participante] = $this->criarCenario();
        $token = app(PresencaQrCodeService::class)->tokenForParticipant($atividade, $participante);

        $this->actingAs($participante)
            ->post(route('presencas.qr.registrar-participante', $atividade), ['token' => $token])
            ->assertForbidden();

        $this->assertDatabaseMissing('presencas', [
            'atividade_id' => $atividade->id,
            'user_id' => $participante->id,
        ]);
    }

    public function test_regenerar_qr_invalida_o_codigo_anterior(): void
    {
        [$atividade] = $this->criarCenario();
        $service = app(PresencaQrCodeService::class);
        $tokenAntigo = $service->token($atividade);

        $service->regenerate($atividade);

        $this->assertFalse($service->isValid($atividade, $tokenAntigo));
    }

    public function test_qr_de_outra_atividade_nao_registra_presenca(): void
    {
        [$atividade, $participante] = $this->criarCenario();
        $outraAtividade = Atividade::create([
            'edicao_id' => $atividade->edicao_id,
            'local_id' => $atividade->local_id,
            'titulo' => 'Outra atividade',
            'descricao' => 'Descrição',
            'tipo' => Atividade::TIPO_PALESTRA,
            'responsavel' => 'Responsável',
            'inicio' => '2026-10-01 11:00:00',
            'duracao_minutos' => 60,
            'data' => '2026-10-01',
            'horario' => '11:00',
            'duracao' => 60,
            'capacidade' => 100,
            'qr_token' => 'token-outra-atividade',
        ]);
        $token = app(PresencaQrCodeService::class)->token($atividade);

        $response = $this->actingAs($participante)
            ->get(route('presencas.qr.registrar', [
                'atividade' => $outraAtividade,
                'token' => $token,
            ]));

        $response->assertRedirect(route('home'));
        $this->assertDatabaseMissing('presencas', [
            'atividade_id' => $outraAtividade->id,
            'user_id' => $participante->id,
        ]);
    }
}
