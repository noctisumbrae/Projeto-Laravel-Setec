<?php

namespace App\Http\Controllers;

use App\Models\Edicao;
use App\Models\Inscricao;

class HomeController extends Controller
{
    public function index()
    {
        $edicao = Edicao::vigente();
        $inscricao = auth()->check()
            ? Inscricao::where('user_id', auth()->id())
                ->when($edicao, fn ($query) => $query->where('edicao_id', $edicao->id))
                ->latest()
                ->first()
            : null;

        return view('home', compact('edicao', 'inscricao'));
    }
}
