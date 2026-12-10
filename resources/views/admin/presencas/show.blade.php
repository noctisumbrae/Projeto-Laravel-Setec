@extends('layouts.app')

@section('title', 'Presenças da atividade')

@section('content')
<main class="container">
    <p><a href="{{ route('admin.presencas.index') }}">&larr; Presenças e QR Codes</a></p>

    <div class="cabecalho-secao">
        <div>
            <h1>{{ $atividade->titulo }}</h1>
            <p class="texto-suave">
                {{ $atividade->inicio->format('d/m/Y H:i') }} ·
                {{ $atividade->local?->nome ?? '-' }} ·
                {{ $atividade->edicao?->nome }}
            </p>
        </div>
        <div class="acoes">
            <a class="botao" href="{{ route('admin.presencas.qr', $atividade) }}">Exibir QR Code</a>
            <a class="botao botao--claro" href="{{ route('admin.presencas.exportar', $atividade) }}">Exportar CSV</a>
        </div>
    </div>

    <div class="grade grade--3 mt">
        <div class="cartao">
            <div class="dado__rotulo">Vagas confirmadas</div>
            <div class="dado__valor">{{ $vinculos->count() }}</div>
        </div>
        <div class="cartao">
            <div class="dado__rotulo">Presentes</div>
            <div class="dado__valor">{{ $presentes }}</div>
        </div>
        <div class="cartao">
            <div class="dado__rotulo">Ausentes</div>
            <div class="dado__valor">{{ $vinculos->count() - $presentes }}</div>
        </div>
    </div>

    @if($vinculos->isEmpty())
        <div class="cartao vazio mt">
            <p>Nenhuma vaga confirmada nesta atividade.</p>
        </div>
    @else
        <div class="tabela-wrap mt">
            <table>
                <thead>
                    <tr>
                        <th>Participante</th>
                        <th>E-mail</th>
                        <th>Presença</th>
                        <th>Registrada em</th>
                        <th>Ação</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($vinculos as $vinculo)
                        <tr>
                            <td>{{ $vinculo->inscricao->user?->name ?? '-' }}</td>
                            <td>{{ $vinculo->inscricao->user?->email ?? '-' }}</td>
                            <td>
                                @if($vinculo->presenca?->presente)
                                    <span class="selo selo--verde">Presente</span>
                                @else
                                    <span class="selo selo--cinza">Ausente</span>
                                @endif
                            </td>
                            <td>{{ $vinculo->presenca?->registrada_em?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td>
                                <form method="POST"
                                      action="{{ route('admin.presencas.alternar', [$atividade, $vinculo]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="botao botao--claro">
                                        {{ $vinculo->presenca?->presente ? 'Marcar ausente' : 'Marcar presente' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</main>
@endsection
