<?php

namespace Tests\Unit;

use App\Models\Atividade;
use App\Models\User;
use App\Services\PresencaQrCodeService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PresencaQrCodeServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=']);
    }

    public function test_qr_compartilhado_expira_em_outro_intervalo(): void
    {
        $atividade = new Atividade();
        $atividade->forceFill(['id' => 12, 'qr_token' => 'token-estavel']);

        $service = app(PresencaQrCodeService::class);
        $agora = Carbon::create(2026, 12, 11, 14, 0, 30);

        $token = $service->token($atividade, $agora);

        $this->assertTrue($service->isValid($atividade, $token, $agora));
        $this->assertNotSame(
            $token,
            $service->token($atividade, $agora->copy()->addSeconds(60))
        );
        $this->assertFalse($service->isValid(
            $atividade,
            $token,
            $agora->copy()->addSeconds(60)
        ));
    }

    public function test_temporizador_conta_ate_a_proxima_renovacao(): void
    {
        $service = app(PresencaQrCodeService::class);

        $this->assertSame(
            1,
            $service->secondsUntilRotation(Carbon::create(2026, 12, 11, 14, 0, 59))
        );
        $this->assertSame(
            60,
            $service->secondsUntilRotation(Carbon::create(2026, 12, 11, 14, 1, 0))
        );
    }

    public function test_qr_individual_esta_vinculado_ao_participante(): void
    {
        $atividade = new Atividade();
        $atividade->forceFill(['id' => 12, 'qr_token' => 'token-estavel']);

        $participante = new User();
        $participante->forceFill(['id' => 44]);

        $service = app(PresencaQrCodeService::class);
        $agora = Carbon::create(2026, 12, 11, 14, 0, 30);
        $token = $service->tokenForParticipant($atividade, $participante, $agora);

        $this->assertSame(
            44,
            $service->participantIdFromToken($atividade, $token, $agora)
        );
        $this->assertNull($service->participantIdFromToken(
            $atividade,
            $token,
            $agora->copy()->addSeconds(60)
        ));
    }
}
