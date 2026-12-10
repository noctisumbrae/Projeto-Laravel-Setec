<?php

namespace Tests\Feature;

use App\Models\Atividade;
use App\Models\Edicao;
use App\Models\Inscricao;
use App\Models\Local;
use App\Models\Presenca;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        $response = $this->actingAs($participante)
            ->get(route('presencas.qr.registrar', ['token' => $atividade->qr_token]));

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

        $this->actingAs($participante)
            ->get(route('presencas.qr.registrar', ['token' => $atividade->qr_token]));

        $response = $this->actingAs($participante)
            ->get(route('presencas.qr.registrar', ['token' => $atividade->qr_token]));

        $response->assertRedirect();
        $this->assertSame(1, Presenca::where('atividade_id', $atividade->id)
            ->where('user_id', $participante->id)
            ->count());
    }

    public function test_inscricao_nao_confirmada_nao_pode_registrar_presenca(): void
    {
        [$atividade, $participante, $inscricao] = $this->criarCenario();
        $inscricao->update(['status' => Inscricao::PENDENTE]);

        $response = $this->actingAs($participante)
            ->get(route('presencas.qr.registrar', ['token' => $atividade->qr_token]));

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

        $response = $this->actingAs($participante)
            ->get(route('presencas.qr.registrar', ['token' => $atividade->qr_token]));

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
}
