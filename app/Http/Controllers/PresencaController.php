<?php

namespace App\Http\Controllers;

use App\Models\Atividade;
use App\Models\Inscricao;
use App\Models\InscricaoAtividade;
use App\Models\Presenca;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * EQUIPE 4 - Check-in do participante por QR Code e histórico de presenças.
 */
class PresencaController extends Controller
{
    public function show(string $token): View
    {
        $atividade = $this->atividadePorToken($token);

        $vinculo = $this->vinculoConfirmado($atividade);

        return view('presencas.checkin', [
            'atividade' => $atividade,
            'vinculo' => $vinculo,
            'presenca' => $vinculo?->presenca,
        ]);
    }

    public function store(Request $request, string $token): RedirectResponse
    {
        $atividade = $this->atividadePorToken($token);
        $vinculo = $this->vinculoConfirmado($atividade);

        if (! $vinculo) {
            return redirect()
                ->route('presencas.checkin', $token)
                ->with('erro', 'Não encontramos uma vaga confirmada sua nesta atividade.');
        }

        if (! $atividade->checkinAberto()) {
            [$abre, $fecha] = $atividade->janelaCheckin();

            return redirect()
                ->route('presencas.checkin', $token)
                ->with('erro', 'O check-in está fechado. Janela permitida: '
                    . $abre->format('d/m/Y H:i') . ' a ' . $fecha->format('d/m/Y H:i') . '.');
        }

        Presenca::updateOrCreate(
            ['inscricao_atividade_id' => $vinculo->id],
            ['presente' => true, 'registrada_em' => now()],
        );

        return redirect()
            ->route('presencas.checkin', $token)
            ->with('sucesso', 'Presença confirmada! Bom evento.');
    }

    public function minhas(): View
    {
        $vinculos = InscricaoAtividade::with(['atividade.local', 'atividade.edicao', 'presenca'])
            ->whereHas('inscricao', fn ($query) => $query->where('user_id', Auth::id()))
            ->where('status', Inscricao::ATIVIDADE_CONFIRMADA)
            ->get()
            ->sortBy(fn (InscricaoAtividade $vinculo) => $vinculo->atividade->inicio)
            ->values();

        return view('presencas.minhas', compact('vinculos'));
    }

    private function atividadePorToken(string $token): Atividade
    {
        return Atividade::with(['edicao', 'local'])
            ->where('qr_token', $token)
            ->firstOrFail();
    }

    private function vinculoConfirmado(Atividade $atividade): ?InscricaoAtividade
    {
        return InscricaoAtividade::with('presenca')
            ->where('atividade_id', $atividade->id)
            ->where('status', Inscricao::ATIVIDADE_CONFIRMADA)
            ->whereHas('inscricao', fn ($query) => $query->where('user_id', Auth::id()))
            ->first();
    }
}
