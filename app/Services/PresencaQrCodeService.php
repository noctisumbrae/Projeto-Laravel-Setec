<?php

namespace App\Services;

use App\Models\Atividade;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class PresencaQrCodeService
{
    private const INTERVALO_SEGUNDOS = 60;

    public function ensureToken(Atividade $atividade): string
    {
        if ($atividade->qr_token) {
            return $atividade->qr_token;
        }

        $token = Str::random(64);
        $atividade->update(['qr_token' => $token]);

        return $token;
    }

    public function url(Atividade $atividade, ?CarbonInterface $agora = null): string
    {
        return route('presencas.qr.registrar', [
            'atividade' => $atividade,
            'token' => $this->token($atividade, $agora),
        ]);
    }

    public function token(Atividade $atividade, ?CarbonInterface $agora = null): string
    {
        $bucket = intdiv(($agora ?? now())->getTimestamp(), self::INTERVALO_SEGUNDOS);
        $mensagem = $atividade->id.':'.$bucket.':'.$this->ensureToken($atividade);

        return $bucket.'.'.hash_hmac('sha256', $mensagem, $this->chave());
    }

    public function isValid(Atividade $atividade, string $token, ?CarbonInterface $agora = null): bool
    {
        if (! preg_match('/^(\d{1,12})\.([a-f0-9]{64})$/D', $token, $partes)) {
            return false;
        }

        $agora ??= now();
        $bucket = intdiv($agora->getTimestamp(), self::INTERVALO_SEGUNDOS);

        if ((int) $partes[1] !== $bucket) {
            return false;
        }

        return hash_equals($this->token($atividade, $agora), $token);
    }

    public function secondsUntilRotation(?CarbonInterface $agora = null): int
    {
        $timestamp = ($agora ?? now())->getTimestamp();

        return self::INTERVALO_SEGUNDOS - ($timestamp % self::INTERVALO_SEGUNDOS);
    }

    public function tokenForParticipant(
        Atividade $atividade,
        User $participante,
        ?CarbonInterface $agora = null
    ): string {
        $bucket = intdiv(($agora ?? now())->getTimestamp(), self::INTERVALO_SEGUNDOS);
        $assinatura = $this->assinaturaParticipante($atividade, $participante->id, $bucket);

        return $participante->id.'.'.$bucket.'.'.$assinatura;
    }

    public function participantIdFromToken(
        Atividade $atividade,
        string $token,
        ?CarbonInterface $agora = null
    ): ?int {
        if (! preg_match('/^(\d{1,12})\.(\d{1,12})\.([a-f0-9]{64})$/D', $token, $partes)) {
            return null;
        }

        $agora ??= now();
        $participantId = (int) $partes[1];
        $bucket = intdiv($agora->getTimestamp(), self::INTERVALO_SEGUNDOS);

        if ($participantId < 1 || (int) $partes[2] !== $bucket) {
            return null;
        }

        $assinatura = $this->assinaturaParticipante($atividade, $participantId, $bucket);

        return hash_equals($assinatura, $partes[3]) ? $participantId : null;
    }

    public function svg(
        Atividade $atividade,
        int $size = 320,
        ?CarbonInterface $agora = null
    ): string
    {
        return QrCode::format('svg')
            ->size($size)
            ->margin(1)
            ->errorCorrection('H')
            ->generate($this->url($atividade, $agora));
    }

    public function svgForToken(string $token, int $size = 320): string
    {
        return QrCode::format('svg')
            ->size($size)
            ->margin(1)
            ->errorCorrection('H')
            ->generate($token);
    }

    public function regenerate(Atividade $atividade): string
    {
        $token = Str::random(64);
        $atividade->update(['qr_token' => $token]);

        return $token;
    }

    private function chave(): string
    {
        $key = (string) config('app.key');

        if (str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);

            if ($decoded === false) {
                throw new \RuntimeException('A chave APP_KEY não contém base64 válido.');
            }

            return $decoded;
        }

        if ($key === '') {
            throw new \RuntimeException('APP_KEY precisa estar configurada para assinar os QR Codes.');
        }

        return $key;
    }

    private function assinaturaParticipante(Atividade $atividade, int $participantId, int $bucket): string
    {
        $mensagem = 'participante:'.$atividade->id.':'.$participantId.':'.$bucket.':'.$this->ensureToken($atividade);

        return hash_hmac('sha256', $mensagem, $this->chave());
    }
}
