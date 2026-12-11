<?php

namespace App\Http\Controllers;

use App\Models\Inscricao;
use App\Models\Atividade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class InscricaoAtividadeController extends Controller
{
    public function edit(Inscricao $inscricao)
    {
        abort_unless($inscricao->user_id === Auth::id(), 403);

        $edicao = $inscricao->edicao;
        $selecionadas = $inscricao->atividades()->pluck('atividades.id')->all();
        $statusAtuais = $inscricao->atividades()
            ->pluck('inscricao_atividade.status', 'atividades.id')
            ->all();
        $porDia = Atividade::where('edicao_id', $inscricao->edicao_id)
            ->with('local')
            ->comOcupacao()
            ->orderBy('inicio')
            ->get();
        $porDia = $porDia->groupBy(fn (Atividade $atividade) => $atividade->inicio->toDateString());

        return view('inscricoes.atividades', compact(
            'inscricao',
            'edicao',
            'porDia',
            'selecionadas',
            'statusAtuais'
        ));
    }

    public function update(Request $request, Inscricao $inscricao)
    {
        abort_unless($inscricao->user_id === Auth::id() && $inscricao->editavel(), 403);

        $dados = $request->validate([
            'atividades' => ['sometimes', 'array'],
            'atividades.*' => [
                'integer',
                Rule::exists('atividades', 'id')->where('edicao_id', $inscricao->edicao_id),
            ],
        ]);

        $atividades = [];
        foreach ($dados['atividades'] ?? [] as $atividadeId) {
            $atividades[$atividadeId] = ['status' => Inscricao::ATIVIDADE_SELECIONADA];
        }

        $inscricao->atividades()->sync($atividades);

        return redirect()->route('inscricoes.show', $inscricao)
            ->with('sucesso', 'Atividades atualizadas com sucesso.');
    }
}
