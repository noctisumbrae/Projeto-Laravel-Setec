<?php

namespace App\Http\Controllers;

use App\Models\Edicao;
use App\Models\Inscricao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * EQUIPE 2 - Inscrição do participante na edição.
 *
 * A inscrição nasce "pendente"; a confirmação é feita pela Equipe 3 após o Pix.
 */
class InscricaoController extends Controller
{
    public function index(): View
    {
        $inscricoes = Inscricao::with('edicao')
            ->withCount('atividades')
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return view('inscricoes.index', compact('inscricoes'));
    }

    public function create(): View|RedirectResponse
    {
        $edicao = Edicao::vigente();

        if (! $edicao) {
            return redirect()->route('home')
                ->with('erro', 'Não há edição com inscrições em andamento.');
        }

        $existente = $this->inscricaoExistente($edicao);
        if ($existente) {
            return redirect()->route('inscricoes.show', $existente)
                ->with('erro', 'Você já está inscrito nesta edição.');
        }

        $motivo = $edicao->motivoInscricaoFechada(Auth::user()->tipo_participante);

        return view('inscricoes.create', compact('edicao', 'motivo'));
    }

    public function store(Request $request): RedirectResponse
    {
        $edicao = Edicao::vigente();

        if (! $edicao) {
            return redirect()->route('home')
                ->with('erro', 'Não há edição com inscrições em andamento.');
        }

        $existente = $this->inscricaoExistente($edicao);
        if ($existente) {
            return redirect()->route('inscricoes.show', $existente)
                ->with('erro', 'Você já está inscrito nesta edição.');
        }

        $motivo = $edicao->motivoInscricaoFechada(Auth::user()->tipo_participante);
        if ($motivo) {
            return redirect()->route('inscricoes.create')->with('erro', $motivo);
        }

        $inscricao = Inscricao::create([
            'user_id' => Auth::id(),
            'edicao_id' => $edicao->id,
            'status' => Inscricao::PENDENTE,
        ]);

        return redirect()
            ->route('inscricoes.atividades.edit', $inscricao)
            ->with('sucesso', 'Inscrição criada! Agora escolha as atividades que deseja assistir.');
    }

    public function show(Inscricao $inscricao): View
    {
        Gate::authorize('view', $inscricao);

        $inscricao->load(['edicao', 'atividades.local', 'inscricaoAtividades.presenca']);

        $atividades = $inscricao->atividades->sortBy('inicio');

        $presencas = $inscricao->inscricaoAtividades
            ->keyBy('atividade_id');

        return view('inscricoes.show', compact('inscricao', 'atividades', 'presencas'));
    }

    public function cancelar(Inscricao $inscricao): RedirectResponse
    {
        Gate::authorize('view', $inscricao);

        if (! $inscricao->editavel()) {
            return redirect()
                ->route('inscricoes.show', $inscricao)
                ->with('erro', 'Somente inscrições pendentes podem ser canceladas.');
        }

        $inscricao->update(['status' => Inscricao::CANCELADA]);

        return redirect()
            ->route('inscricoes.index')
            ->with('sucesso', 'Inscrição cancelada.');
    }

    private function inscricaoExistente(Edicao $edicao): ?Inscricao
    {
        return Inscricao::where('user_id', Auth::id())
            ->where('edicao_id', $edicao->id)
            ->first();
    }
}
