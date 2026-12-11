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

        if (! in_array($tipo, ['', Atividade::TIPO_PALESTRA, Atividade::TIPO_MINICURSO], true)) {
            $tipo = '';
        }

        $porDia = collect();

        if ($edicao) {
            $porDia = Atividade::query()
                ->where('edicao_id', $edicao->id)
                ->when($tipo !== '', fn ($query) => $query->where('tipo', $tipo))
                ->with('local')
                ->comOcupacao()
                ->orderBy('inicio')
                ->get()
                ->groupBy(fn (Atividade $atividade) => $atividade->inicio->toDateString());
        }

        return view('programacao.index', compact('edicao', 'porDia', 'tipo'));
    }

    public function show($atividadeId)
    {
        $atividade = Atividade::find($atividadeId);
        
        if (!$atividade) {
            abort(404);
        }
        
        return view('programacao.show', compact('atividade'));
    }
}
