<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Atividade;
use App\Models\Edicao;
use App\Models\Inscricao;
use App\Models\InscricaoAtividade;
use App\Services\QrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * EQUIPE 4 - Painel administrativo de presenças.
 *
 * Permite acompanhar a ocupação/comparecimento por atividade, marcar presença
 * manualmente, exibir o QR Code e regenerar o token (invalidando QR antigos).
 */
class PresencaAdminController extends Controller
{
    public function index(Request $request): View
    {
        $edicoes = Edicao::orderByDesc('ano')->get();

        $edicaoSelecionada = (int) $request->query('edicao_id', 0);

        $edicao = $edicoes->firstWhere('id', $edicaoSelecionada)
            ?? Edicao::vigente()
            ?? $edicoes->first();

        $atividades = collect();

        if ($edicao) {
            $atividades = Atividade::with('local')
                ->where('edicao_id', $edicao->id)
                ->withCount([
                    'inscricaoAtividades as confirmados' => fn ($query) => $query
                        ->where('status', Inscricao::ATIVIDADE_CONFIRMADA),
                    'presencas as presentes' => fn ($query) => $query
                        ->where('presente', true),
                ])
                ->orderBy('inicio')
                ->get();
        }

        return view('admin.presencas.index', compact(
            'edicoes',
            'edicao',
            'atividades',
        ));
    }

    public function show(Atividade $atividade): View
    {
        $atividade->load(['edicao', 'local']);

        $vinculos = InscricaoAtividade::with(['inscricao.user', 'presenca'])
            ->where('atividade_id', $atividade->id)
            ->where('status', Inscricao::ATIVIDADE_CONFIRMADA)
            ->get()
            ->sortBy(fn (InscricaoAtividade $vinculo) => $vinculo->inscricao->user?->name)
            ->values();

        $presentes = $vinculos->filter(fn (InscricaoAtividade $vinculo) => $vinculo->presenca?->presente)->count();

        return view('admin.presencas.show', compact('atividade', 'vinculos', 'presentes'));
    }

    public function alternar(Request $request, Atividade $atividade, InscricaoAtividade $inscricaoAtividade): RedirectResponse
    {
        abort_unless($inscricaoAtividade->atividade_id === $atividade->id, 404);

        if ($inscricaoAtividade->status !== Inscricao::ATIVIDADE_CONFIRMADA) {
            return back()->with('erro', 'Só é possível registrar presença de vagas confirmadas.');
        }

        $presenca = $inscricaoAtividade->presenca;
        $novoEstado = ! ($presenca?->presente ?? false);

        $inscricaoAtividade->presenca()->updateOrCreate(
            ['inscricao_atividade_id' => $inscricaoAtividade->id],
            [
                'presente' => $novoEstado,
                'registrada_em' => $novoEstado ? now() : null,
            ],
        );

        return back()->with(
            'sucesso',
            $novoEstado ? 'Presença registrada.' : 'Presença removida.',
        );
    }

    public function qr(Atividade $atividade, QrCodeService $qrCode): View
    {
        $atividade->load(['edicao', 'local']);

        $url = $qrCode->urlCheckin($atividade);

        return view('admin.presencas.qr', [
            'atividade' => $atividade,
            'url' => $url,
            'svg' => $qrCode->svg($url),
        ]);
    }

    public function regenerar(Atividade $atividade, QrCodeService $qrCode): RedirectResponse
    {
        $qrCode->regenerar($atividade);

        return redirect()
            ->route('admin.presencas.qr', $atividade)
            ->with('sucesso', 'Novo token gerado. Os QR Codes antigos não funcionam mais.');
    }

    public function exportar(Atividade $atividade): StreamedResponse
    {
        $vinculos = InscricaoAtividade::with(['inscricao.user', 'presenca'])
            ->where('atividade_id', $atividade->id)
            ->where('status', Inscricao::ATIVIDADE_CONFIRMADA)
            ->get()
            ->sortBy(fn (InscricaoAtividade $vinculo) => $vinculo->inscricao->user?->name);

        $nome = 'presencas-atividade-' . $atividade->id . '.csv';

        return response()->streamDownload(function () use ($vinculos): void {
            $arquivo = fopen('php://output', 'w');

            if ($arquivo === false) {
                return;
            }

            fwrite($arquivo, "\xEF\xBB\xBF");
            fputcsv($arquivo, ['Participante', 'E-mail', 'Presença', 'Registrada em'], ';', '"', '');

            foreach ($vinculos as $vinculo) {
                fputcsv($arquivo, [
                    $vinculo->inscricao->user?->name ?? '-',
                    $vinculo->inscricao->user?->email ?? '-',
                    $vinculo->presenca?->presente ? 'Presente' : 'Ausente',
                    $vinculo->presenca?->registrada_em?->format('d/m/Y H:i') ?? '-',
                ], ';', '"', '');
            }

            fclose($arquivo);
        }, $nome, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
