<?php

namespace App\Services;

use App\Models\Atividade;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;

/**
 * EQUIPE 4 - Geração de tokens e QR Codes de presença.
 *
 * Cada atividade possui um token único. O QR Code aponta para a rota de
 * check-in; ao regenerar o token, os QR Codes impressos anteriormente deixam
 * de funcionar.
 */
class QrCodeService
{
    public function tokenPara(Atividade $atividade): string
    {
        if (blank($atividade->qr_token)) {
            $atividade->forceFill(['qr_token' => $this->novoToken()])->save();
        }

        return $atividade->qr_token;
    }

    public function regenerar(Atividade $atividade): string
    {
        $atividade->forceFill(['qr_token' => $this->novoToken()])->save();

        return $atividade->qr_token;
    }

    public function urlCheckin(Atividade $atividade): string
    {
        return route('presencas.checkin', [
            'token' => $this->tokenPara($atividade),
        ]);
    }

    /** Retorna o QR Code como SVG (não depende de extensões de imagem). */
    public function svg(string $conteudo, int $tamanho = 320): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($tamanho, 2),
            new SvgImageBackEnd(),
        );

        return (new Writer($renderer))->writeString($conteudo);
    }

    private function novoToken(): string
    {
        return Str::random(64);
    }
}
