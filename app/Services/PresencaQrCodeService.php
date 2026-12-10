<?php

namespace App\Services;

use App\Models\Atividade;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class PresencaQrCodeService
{
    public function ensureToken(Atividade $atividade): string
    {
        if ($atividade->qr_token) {
            return $atividade->qr_token;
        }

        $token = Str::random(64);
        $atividade->update(['qr_token' => $token]);

        return $token;
    }

    public function url(Atividade $atividade): string
    {
        return route('presencas.qr.registrar', ['token' => $this->ensureToken($atividade)]);
    }

    public function svg(Atividade $atividade, int $size = 320): string
    {
        return QrCode::format('svg')
            ->size($size)
            ->margin(1)
            ->errorCorrection('H')
            ->generate($this->url($atividade));
    }

    public function regenerate(Atividade $atividade): string
    {
        $token = Str::random(64);
        $atividade->update(['qr_token' => $token]);

        return $token;
    }
}
