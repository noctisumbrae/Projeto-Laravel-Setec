<?php

namespace App\Http\Controllers;

use App\Models\Atividade;
use App\Services\PresencaQrCodeService;
use Illuminate\Http\Request;

class PresencaQrController extends Controller
{
    public function show(Request $request, Atividade $atividade, PresencaQrCodeService $service)
    {
        abort_unless($request->user()?->ehAdmin(), 403);

        $url = $service->url($atividade);
        $qrcode = $service->svg($atividade, 320);
        $refreshIn = $service->secondsUntilRotation() + 1;

        return view('presencas.qrcode', compact('atividade', 'qrcode', 'url', 'refreshIn'));
    }

    public function regenerar(Request $request, Atividade $atividade, PresencaQrCodeService $service)
    {
        abort_unless($request->user()?->ehAdmin(), 403);

        $service->regenerate($atividade);

        return back()->with('success', 'QR Code regenerado com sucesso.');
    }
}
