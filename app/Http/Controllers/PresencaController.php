<?php

namespace App\Http\Controllers;

use App\Models\Atividade;
use App\Models\Presenca;
use App\Models\Inscricao;
use App\Models\User;
use App\Services\PresencaQrCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PresencaController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->ehAdmin(), 403);

        $atividades = Atividade::withCount('presencas')
            ->orderBy('data')
            ->orderBy('horario')
            ->get();

        return view('presencas.index', compact('atividades'));
    }

    public function show(Request $request, Atividade $atividade)
    {
        abort_unless($request->user()?->ehAdmin(), 403);

        $presencas = $atividade->presencas()->with('participante')->get();
        $presentes = $presencas->pluck('user_id')->all();

        $ausentes = DB::table('inscricao_atividade')
            ->join('inscricoes', 'inscricoes.id', '=', 'inscricao_atividade.inscricao_id')
            ->join('users', 'users.id', '=', 'inscricoes.user_id')
            ->where('inscricao_atividade.atividade_id', $atividade->id)
            ->where('inscricao_atividade.status', Inscricao::ATIVIDADE_CONFIRMADA)
            ->whereNotIn('users.id', $presentes)
            ->select('users.id', 'users.name', 'users.email')
            ->get();

        return view('presencas.show', compact('atividade', 'presencas', 'ausentes'));
    }

    public function registrarPorQr(
        Request $request,
        Atividade $atividade,
        string $token,
        PresencaQrCodeService $qrCodeService
    )
    {
        $user = $request->user();

        abort_if(! $user, 403);

        if (! $qrCodeService->isValid($atividade, $token)) {
            return redirect()->route('home')
                ->with('error', 'Este QR Code expirou. Solicite o código atualizado para registrar presença.');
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
            return back()->with('error', 'QR Code inválido ou expirado. Peça ao aluno para atualizar o código.');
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
            return back()->with('error', 'O aluno precisa ter inscrição confirmada nesta atividade.');
        }

        if (Presenca::where('atividade_id', $atividade->id)->where('user_id', $participante->id)->exists()) {
            return back()->with('error', 'A presença deste aluno já foi registrada nesta atividade.');
        }

        Presenca::create([
            'inscricao_id' => $inscricao->id,
            'atividade_id' => $atividade->id,
            'user_id' => $participante->id,
            'registrada_em' => now(),
            'tipo' => 'qr',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Presença registrada com sucesso!');
    }

    public function registrarManual(Request $request, Atividade $atividade)
    {
        abort_unless($request->user()?->ehAdmin(), 403);

        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'justificativa' => ['required', 'string', 'min:5'],
        ]);

        $inscricao = Inscricao::where('user_id', $data['user_id'])
            ->where('edicao_id', $atividade->edicao_id)
            ->where('status', Inscricao::CONFIRMADA)
            ->first();

        if (! $inscricao) {
            return back()->with('error', 'Participante sem inscrição confirmada nesta edição.');
        }

        if (Presenca::where('atividade_id', $atividade->id)->where('user_id', $data['user_id'])->exists()) {
            return back()->with('error', 'A presença deste participante já está registrada.');
        }

        Presenca::create([
            'inscricao_id' => $inscricao->id,
            'atividade_id' => $atividade->id,
            'user_id' => $data['user_id'],
            'registrada_em' => now(),
            'tipo' => 'manual',
            'justificativa' => $data['justificativa'],
            'corrigida_por' => $request->user()->id,
        ]);

        return back()->with('success', 'Presença manual registrada com sucesso!');
    }

    public function exportar(Request $request, Atividade $atividade): StreamedResponse
    {
        abort_unless($request->user()?->ehAdmin(), 403);

        $presencas = $atividade->presencas()
            ->with('participante')
            ->orderBy('registrada_em')
            ->get();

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
