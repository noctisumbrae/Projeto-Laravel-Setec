@extends('layouts.app')

@section('title', 'Minhas inscrições')

@section('content')
    <div class="cabecalho-secao">
        <h1>Minhas inscrições</h1>
        <a class="botao" href="{{ route('inscricoes.create') }}">Nova inscrição</a>
    </div>

    @if($inscricoes->isEmpty())
        <div class="cartao vazio">
            <p>Você ainda não possui inscrições.</p>
            <p class="texto-suave">Escolha a edição atual e garanta sua participação.</p>
        </div>
    @else
        <div class="tabela-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Edição</th>
                        <th>Status</th>
                        <th>Atividades</th>
                        <th>Data</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($inscricoes as $inscricao)
                        <tr>
                            <td>{{ $inscricao->edicao?->nome ?? '-' }}</td>
                            <td>
                                <span class="selo {{ $inscricao->classe_status }}">
                                    {{ $inscricao->rotulo_status }}
                                </span>
                            </td>
                            <td>{{ $inscricao->atividades_count }}</td>
                            <td>{{ $inscricao->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td>
                                <a href="{{ route('inscricoes.show', $inscricao) }}">Detalhes</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
