<?php

namespace App\Http\Controllers;

use App\Models\Atividade;
use App\Models\Edicao;
use Illuminate\Http\Request;

class ProgramacaoController extends Controller
{
    public function index(Request $request)
    {
        $edicao = Edicao::vigente();

        $tipo = $request->query('tipo');

        if (! in_array($tipo, [Atividade::TIPO_PALESTRA, Atividade::TIPO_MINICURSO], true)) {
            $tipo = null;
        }

        $porDia = collect();

        if ($edicao) {
            $porDia = Atividade::with('local')
                ->comOcupacao()
                ->where('edicao_id', $edicao->id)
                ->when($tipo, fn ($query) => $query->where('tipo', $tipo))
                ->orderBy('inicio')
                ->get()
                ->groupBy(fn (Atividade $atividade) => $atividade->inicio->toDateString());
        }

        return view('programacao.index', compact('edicao', 'tipo', 'porDia'));
    }

    public function show(Atividade $atividade)
    {
        $atividade->load(['local', 'edicao'])->loadCount([
            'inscricoes as ocupadas' => fn ($query) => $query
                ->where('inscricao_atividade.status', \App\Models\Inscricao::ATIVIDADE_CONFIRMADA),
        ]);

        return view('programacao.show', compact('atividade'));
    }
}
