<?php

namespace App\Http\Controllers;

use App\Models\Atividade;
use App\Models\User;
use App\Services\PresencaQrCodeService;
use Illuminate\Http\Request;

class PresencaQrController extends Controller
{
    public function show(Request $request, Atividade $atividade, PresencaQrCodeService $service)
    {
        abort_unless($request->user()?->ehAdmin(), 403);

        $agora = now();
        $url = $service->url($atividade, $agora);
        $qrcode = $service->svg($atividade, 320, $agora);
        $refreshIn = $service->secondsUntilRotation($agora);

        return view('presencas.qrcode', compact('atividade', 'qrcode', 'url', 'refreshIn'));
    }

    public function showParticipante(Request $request, Atividade $atividade, PresencaQrCodeService $service)
    {
        $participante = $request->user();
        abort_unless(
            $participante instanceof User
                && ! $participante->ehAdmin()
                && $atividade->participanteConfirmado($participante),
            403
        );

        $agora = now();
        $token = $service->tokenForParticipant($atividade, $participante, $agora);
        $qrcode = $service->svgForToken($token, 320);
        $refreshIn = $service->secondsUntilRotation($agora);

        return view('presencas.qrcode-participante', compact(
            'atividade',
            'token',
            'qrcode',
            'refreshIn'
        ));
    }

    public function regenerar(Request $request, Atividade $atividade, PresencaQrCodeService $service)
    {
        abort_unless($request->user()?->ehAdmin(), 403);

        $service->regenerate($atividade);

        return back()->with('success', 'QR Code regenerado com sucesso.');
    }
}
