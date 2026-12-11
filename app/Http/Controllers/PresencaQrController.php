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

        return view('presencas.qrcode', [
            'atividade' => $atividade,
            'qrcode' => $service->svg($atividade, 320, $agora),
            'url' => $service->url($atividade, $agora),
            'refreshIn' => $service->secondsUntilRotation($agora),
        ]);
    }

    public function showParticipante(Request $request, Atividade $atividade, PresencaQrCodeService $service)
    {
        $participante = $request->user();
        abort_unless($participante instanceof User && ! $participante->ehAdmin(), 403);
        abort_unless($atividade->participanteConfirmado($participante), 403);

        $agora = now();
        $token = $service->tokenForParticipant($atividade, $participante, $agora);

        return view('presencas.qrcode-participante', [
            'atividade' => $atividade,
            'token' => $token,
            'qrcode' => $service->svgForToken($token, 320),
            'refreshIn' => $service->secondsUntilRotation($agora),
        ]);
    }

    public function regenerar(Request $request, Atividade $atividade, PresencaQrCodeService $service)
    {
        abort_unless($request->user()?->ehAdmin(), 403);

        $service->regenerate($atividade);

        return back()->with('success', 'QR Code regenerado com sucesso.');
    }
}
