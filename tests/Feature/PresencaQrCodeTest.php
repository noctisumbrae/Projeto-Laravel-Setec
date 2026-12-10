<?php

namespace Tests\Feature;

use App\Models\Atividade;
use App\Models\Inscricao;
use App\Models\InscricaoAtividade;
use App\Models\User;
use App\Services\QrCodeService;
use Database\Seeders\Equipe2DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * EQUIPE 4 - check-in por QR Code e painel administrativo de presenças.
 */
class PresencaQrCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(Equipe2DemoSeeder::class);
    }

    private function usuario(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function atividadeConfirmadaDe(User $user): Atividade
    {
        return Atividade::whereHas('inscricaoAtividades.inscricao', function ($query) use ($user): void {
            $query->where('user_id', $user->id);
        })
            ->whereHas('inscricaoAtividades', fn ($query) => $query->where('status', Inscricao::ATIVIDADE_CONFIRMADA))
            ->firstOrFail();
    }

    public function test_checkin_registra_presenca_para_vaga_confirmada(): void
    {
        config(['app.presenca_sem_janela' => true]);

        $ocupante = $this->usuario('ocupante@teste.test');
        $atividade = $this->atividadeConfirmadaDe($ocupante);

        $token = app(QrCodeService::class)->tokenPara($atividade);

        $this->actingAs($ocupante)
            ->get(route('presencas.checkin', $token))
            ->assertOk()
            ->assertSee($atividade->titulo);

        $this->actingAs($ocupante)
            ->post(route('presencas.checkin.store', $token))
            ->assertRedirect(route('presencas.checkin', $token))
            ->assertSessionHas('sucesso');

        $this->assertDatabaseHas('presencas', [
            'presente' => true,
        ]);

        $this->assertDatabaseCount('presencas', 1);
    }

    public function test_checkin_exige_vaga_confirmada(): void
    {
        config(['app.presenca_sem_janela' => true]);

        $aluno = $this->usuario('aluno@fatec.test');
        $atividade = Atividade::firstOrFail();

        $inscricao = Inscricao::firstOrCreate(
            ['user_id' => $aluno->id, 'edicao_id' => $atividade->edicao_id],
            ['status' => Inscricao::PENDENTE],
        );

        InscricaoAtividade::updateOrCreate(
            ['inscricao_id' => $inscricao->id, 'atividade_id' => $atividade->id],
            ['status' => Inscricao::ATIVIDADE_SELECIONADA],
        );

        $token = app(QrCodeService::class)->tokenPara($atividade);

        $this->actingAs($aluno)
            ->post(route('presencas.checkin.store', $token))
            ->assertSessionHas('erro');

        $this->assertDatabaseCount('presencas', 0);
    }

    public function test_checkin_fecha_fora_da_janela_de_horario(): void
    {
        config(['app.presenca_sem_janela' => false]);

        $ocupante = $this->usuario('ocupante@teste.test');
        $atividade = $this->atividadeConfirmadaDe($ocupante);

        // A atividade de demonstração acontece daqui a dois dias.
        $this->assertFalse($atividade->checkinAberto());

        $token = app(QrCodeService::class)->tokenPara($atividade);

        $this->actingAs($ocupante)
            ->post(route('presencas.checkin.store', $token))
            ->assertSessionHas('erro');

        $this->assertDatabaseCount('presencas', 0);
    }

    public function test_token_invalido_retorna_404(): void
    {
        $this->actingAs($this->usuario('aluno@fatec.test'))
            ->get('/presenca/token-que-nao-existe')
            ->assertNotFound();
    }

    public function test_participante_nao_acessa_painel_administrativo(): void
    {
        $this->actingAs($this->usuario('aluno@fatec.test'))
            ->get(route('admin.presencas.index'))
            ->assertForbidden();
    }

    public function test_admin_ve_qr_code_e_pode_regenerar_token(): void
    {
        $admin = $this->usuario('admin@fatec.test');
        $atividade = Atividade::firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.presencas.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.presencas.qr', $atividade))
            ->assertOk()
            ->assertSee('<svg', false);

        $tokenAntigo = app(QrCodeService::class)->tokenPara($atividade);

        $this->actingAs($admin)
            ->post(route('admin.presencas.regenerar', $atividade))
            ->assertRedirect(route('admin.presencas.qr', $atividade));

        $tokenNovo = $atividade->fresh()->qr_token;

        $this->assertNotSame($tokenAntigo, $tokenNovo);

        $this->get(route('presencas.checkin', $tokenAntigo))->assertNotFound();
        $this->get(route('presencas.checkin', $tokenNovo))->assertOk();
    }

    public function test_admin_marca_e_desmarca_presenca_manualmente(): void
    {
        $admin = $this->usuario('admin@fatec.test');
        $ocupante = $this->usuario('ocupante@teste.test');
        $atividade = $this->atividadeConfirmadaDe($ocupante);

        $vinculo = InscricaoAtividade::where('atividade_id', $atividade->id)
            ->where('status', Inscricao::ATIVIDADE_CONFIRMADA)
            ->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.presencas.alternar', [$atividade, $vinculo]))
            ->assertRedirect();

        $this->assertDatabaseHas('presencas', [
            'inscricao_atividade_id' => $vinculo->id,
            'presente' => true,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.presencas.alternar', [$atividade, $vinculo]))
            ->assertRedirect();

        $this->assertDatabaseHas('presencas', [
            'inscricao_atividade_id' => $vinculo->id,
            'presente' => false,
        ]);
    }
}
