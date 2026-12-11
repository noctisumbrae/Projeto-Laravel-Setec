<?php

namespace App\Http\Controllers;

use App\Models\Atividade;
use App\Models\Inscricao;
use App\Models\Presenca;
use App\Models\User;
use App\Services\PresencaQrCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PresencaController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->ehAdmin(), 403);

        $atividades = Atividade::withCount('presencas')
            ->orderBy('inicio')
            ->get();

        return view('presencas.index', compact('atividades'));
    }

    public function show(Request $request, Atividade $atividade)
    {
        abort_unless($request->user()?->ehAdmin(), 403);

        $presencas = $atividade->presencas()->with('participante')->get();
        $presentes = $presencas->pluck('user_id')->all();

        $ausentes = $atividade->inscricoes()
            ->wherePivot('status', Inscricao::ATIVIDADE_CONFIRMADA)
            ->with('user')
            ->get()
            ->filter(fn ($inscricao) => ! in_array($inscricao->user_id, $presentes, true));

        return view('presencas.show', compact('atividade', 'presencas', 'ausentes'));
    }

    public function registrarPorQr(
        Request $request,
        Atividade $atividade,
        string $token,
        PresencaQrCodeService $qrCodeService
    ) {
        $user = $request->user();
        abort_if(! $user, 403);

        if (! $qrCodeService->isValid($atividade, $token)) {
            return redirect()->route('home')
                ->with('error', 'Este QR Code expirou. Solicite o código atualizado.');
        }

        return $this->registrarPresencaQr($request, $atividade, $user);
    }

    public function registrarParticipantePorQr(
        Request $request,
        Atividade $atividade,
        PresencaQrCodeService $qrCodeService
    ) {
        abort_unless($request->user()?->ehAdmin(), 403);

        $dados = $request->validate([
            'token' => ['required', 'string', 'max:160'],
        ]);

        $participanteId = $qrCodeService->participantIdFromToken($atividade, $dados['token']);
        $participante = $participanteId ? User::find($participanteId) : null;

        if (! $participante) {
            return back()->with('error', 'QR Code inválido ou expirado.');
        }

        return $this->registrarPresencaQr($request, $atividade, $participante);
    }

    private function registrarPresencaQr(Request $request, Atividade $atividade, User $participante)
    {
        $agora = Carbon::now();

        if ($atividade->presenca_inicio && $agora->lt($atividade->presenca_inicio)) {
            return back()->with('error', 'O registro de presença ainda não foi liberado.');
        }
        if ($atividade->presenca_fim && $agora->gt($atividade->presenca_fim)) {
            return back()->with('error', 'O período para registro de presença já encerrou.');
        }

        $inscricao = Inscricao::where('user_id', $participante->id)
            ->where('edicao_id', $atividade->edicao_id)
            ->where('status', Inscricao::CONFIRMADA)
            ->whereHas('atividades', function ($query) use ($atividade) {
                $query->where('atividades.id', $atividade->id)
                    ->where('inscricao_atividade.status', Inscricao::ATIVIDADE_CONFIRMADA);
            })
            ->first();

        if (! $inscricao) {
            return back()->with('error', 'O participante precisa ter inscrição confirmada nesta atividade.');
        }

        $vinculoId = DB::table('inscricao_atividade')
            ->where('inscricao_id', $inscricao->id)
            ->where('atividade_id', $atividade->id)
            ->where('status', Inscricao::ATIVIDADE_CONFIRMADA)
            ->value('id');

        if (! $vinculoId) {
            return back()->with('error', 'O participante não possui vaga confirmada nesta atividade.');
        }

        $presencaExistente = Presenca::where('atividade_id', $atividade->id)
            ->where('user_id', $participante->id)
            ->exists();

        if ($presencaExistente) {
            return back()->with('error', 'A presença deste participante já foi registrada.');
        }

        Presenca::create([
            'inscricao_atividade_id' => $vinculoId,
            'inscricao_id' => $inscricao->id,
            'atividade_id' => $atividade->id,
            'user_id' => $participante->id,
            'presente' => true,
            'registrada_em' => $agora,
            'tipo' => 'qr',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Presença registrada com sucesso!');
    }

    public function registrarManual(Request $request, Atividade $atividade)
    {
        abort_unless($request->user()?->ehAdmin(), 403);

        $dados = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'justificativa' => ['required', 'string', 'min:5'],
        ]);

        $inscricao = Inscricao::where('user_id', $dados['user_id'])
            ->where('edicao_id', $atividade->edicao_id)
            ->where('status', Inscricao::CONFIRMADA)
            ->first();

        if (! $inscricao) {
            return back()->with('error', 'Participante sem inscrição confirmada nesta edição.');
        }

        $vinculoId = DB::table('inscricao_atividade')
            ->where('inscricao_id', $inscricao->id)
            ->where('atividade_id', $atividade->id)
            ->where('status', Inscricao::ATIVIDADE_CONFIRMADA)
            ->value('id');

        if (! $vinculoId) {
            return back()->with('error', 'Participante sem vaga confirmada nesta atividade.');
        }

        if (Presenca::where('atividade_id', $atividade->id)->where('user_id', $dados['user_id'])->exists()) {
            return back()->with('error', 'A presença deste participante já está registrada.');
        }

        Presenca::create([
            'inscricao_atividade_id' => $vinculoId,
            'inscricao_id' => $inscricao->id,
            'atividade_id' => $atividade->id,
            'user_id' => $dados['user_id'],
            'presente' => true,
            'registrada_em' => now(),
            'tipo' => 'manual',
            'justificativa' => $dados['justificativa'],
            'corrigida_por' => $request->user()->id,
        ]);

        return back()->with('success', 'Presença manual registrada com sucesso!');
    }

    public function exportar(Request $request, Atividade $atividade): StreamedResponse
    {
        abort_unless($request->user()?->ehAdmin(), 403);

        $presencas = $atividade->presencas()->with('participante')->orderBy('registrada_em')->get();
        $filename = 'presencas-atividade-'.$atividade->id.'.csv';

        return response()->streamDownload(function () use ($presencas) {
            $saida = fopen('php://output', 'w');
            fputcsv($saida, ['Nome', 'E-mail', 'Tipo', 'Registrada em', 'Justificativa']);

            foreach ($presencas as $presenca) {
                fputcsv($saida, [
                    $presenca->participante->name,
                    $presenca->participante->email,
                    $presenca->tipo,
                    $presenca->registrada_em->format('d/m/Y H:i'),
                    $presenca->justificativa,
                ]);
            }

            fclose($saida);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
