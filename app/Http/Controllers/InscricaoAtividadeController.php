<?php

namespace App\Http\Controllers;

use App\Models\Atividade;
use App\Models\Inscricao;
use App\Models\InscricaoAtividade;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * EQUIPE 2 - Escolha das atividades de uma inscrição.
 *
 * Regras: só é possível alterar enquanto a inscrição está pendente; atividades
 * com vaga confirmada não podem ser removidas; a seleção não pode ter conflito
 * de horário nem ultrapassar os limites da edição.
 */
class InscricaoAtividadeController extends Controller
{
    public function edit(Inscricao $inscricao): View
    {
        Gate::authorize('update', $inscricao);

        $inscricao->load('edicao');
        $edicao = $inscricao->edicao;

        $atividades = Atividade::with('local')
            ->comOcupacao()
            ->where('edicao_id', $edicao->id)
            ->orderBy('inicio')
            ->get();

        $porDia = $atividades->groupBy(
            fn (Atividade $atividade) => $atividade->inicio->toDateString()
        );

        $statusAtuais = $inscricao->atividades
            ->mapWithKeys(fn (Atividade $atividade) => [$atividade->id => $atividade->pivot->status])
            ->all();

        $selecionadas = array_keys($statusAtuais);

        return view('inscricoes.atividades', compact(
            'inscricao',
            'edicao',
            'porDia',
            'selecionadas',
            'statusAtuais',
        ));
    }

    public function update(Request $request, Inscricao $inscricao): RedirectResponse
    {
        Gate::authorize('update', $inscricao);

        $dados = $request->validate([
            'atividades' => ['nullable', 'array'],
            'atividades.*' => ['integer', 'distinct', 'exists:atividades,id'],
        ], [], ['atividades' => 'atividades']);

        $edicao = $inscricao->edicao;

        // Atividades com vaga confirmada não podem ser removidas.
        $confirmadas = $inscricao->atividades()
            ->wherePivot('status', Inscricao::ATIVIDADE_CONFIRMADA)
            ->pluck('atividades.id');

        $ids = collect($dados['atividades'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->merge($confirmadas)
            ->unique()
            ->values();

        $atividades = Atividade::with('local')
            ->comOcupacao()
            ->where('edicao_id', $edicao->id)
            ->whereIn('id', $ids)
            ->get();

        if ($atividades->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'atividades' => 'Uma das atividades escolhidas não pertence a esta edição.',
            ]);
        }

        $this->validarLimites($edicao, $atividades);
        $this->validarConflitos($atividades);
        $this->validarVagas($inscricao, $atividades, $confirmadas);

        DB::transaction(function () use ($inscricao, $ids, $confirmadas): void {
            // Remove apenas escolhas que ainda não ocupam vaga.
            $inscricao->inscricaoAtividades()
                ->where('status', '!=', Inscricao::ATIVIDADE_CONFIRMADA)
                ->delete();

            foreach ($ids as $atividadeId) {
                InscricaoAtividade::updateOrCreate(
                    [
                        'inscricao_id' => $inscricao->id,
                        'atividade_id' => $atividadeId,
                    ],
                    [
                        'status' => $confirmadas->contains($atividadeId)
                            ? Inscricao::ATIVIDADE_CONFIRMADA
                            : Inscricao::ATIVIDADE_SELECIONADA,
                    ],
                );
            }
        });

        return redirect()
            ->route('inscricoes.show', $inscricao)
            ->with('sucesso', 'Atividades salvas com sucesso.');
    }

    private function validarLimites(\App\Models\Edicao $edicao, $atividades): void
    {
        $palestras = $atividades->where('tipo', Atividade::TIPO_PALESTRA)->count();
        $minicursos = $atividades->where('tipo', Atividade::TIPO_MINICURSO)->count();

        if ($edicao->limite_palestras !== null && $palestras > $edicao->limite_palestras) {
            throw ValidationException::withMessages([
                'atividades' => "Esta edição permite no máximo {$edicao->limite_palestras} palestra(s).",
            ]);
        }

        if ($edicao->limite_minicursos !== null && $minicursos > $edicao->limite_minicursos) {
            throw ValidationException::withMessages([
                'atividades' => "Esta edição permite no máximo {$edicao->limite_minicursos} minicurso(s).",
            ]);
        }
    }

    private function validarConflitos($atividades): void
    {
        $conflitos = Atividade::encontrarConflitos($atividades);

        if ($conflitos !== []) {
            $pares = collect($conflitos)
                ->map(fn (array $par) => "{$par[0]->titulo} x {$par[1]->titulo}")
                ->implode('; ');

            throw ValidationException::withMessages([
                'atividades' => "Há atividades com horários sobrepostos: {$pares}.",
            ]);
        }
    }

    private function validarVagas(Inscricao $inscricao, $atividades, $confirmadas): void
    {
        $statusAtuais = $inscricao->atividades
            ->mapWithKeys(fn (Atividade $atividade) => [$atividade->id => $atividade->pivot->status]);

        foreach ($atividades as $atividade) {
            $jaPossui = $confirmadas->contains($atividade->id)
                || in_array($statusAtuais->get($atividade->id), [
                    Inscricao::ATIVIDADE_SELECIONADA,
                    Inscricao::ATIVIDADE_CONFIRMADA,
                ], true);

            if (! $jaPossui && $atividade->vagas_disponiveis <= 0) {
                throw ValidationException::withMessages([
                    'atividades' => "A atividade \"{$atividade->titulo}\" está lotada.",
                ]);
            }
        }
    }
}
