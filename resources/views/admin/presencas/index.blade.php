@extends('layouts.app')

@section('title', 'Presenças e QR Codes')

@section('content')
<main class="container">
    <div class="cabecalho-secao">
        <h1>Presenças e QR Codes</h1>
    </div>

    <form method="GET" action="{{ route('admin.presencas.index') }}" class="filtro">
        <label for="edicao_id">Edição:</label>
        <select id="edicao_id" name="edicao_id" onchange="this.form.submit()">
            @foreach($edicoes as $opcao)
                <option value="{{ $opcao->id }}" @selected($edicao && $opcao->id === $edicao->id)>
                    {{ $opcao->nome }} ({{ $opcao->ano }})
                </option>
            @endforeach
        </select>
        <noscript><button type="submit" class="botao botao--claro">Filtrar</button></noscript>
    </form>

    @if(! $edicao)
        <div class="cartao vazio mt"><p>Nenhuma edição cadastrada.</p></div>
    @elseif($atividades->isEmpty())
        <div class="cartao vazio mt"><p>Nenhuma atividade cadastrada nesta edição.</p></div>
    @else
        <div class="tabela-wrap mt">
            <table>
                <thead>
                    <tr>
                        <th>Atividade</th>
                        <th>Quando</th>
                        <th>Local</th>
                        <th>Confirmados</th>
                        <th>Presentes</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($atividades as $atividade)
                        <tr>
                            <td>
                                {{ $atividade->titulo }}
                                <div class="campo__ajuda">{{ $atividade->rotulo_tipo }}</div>
                            </td>
                            <td>{{ $atividade->inicio->format('d/m/Y H:i') }}</td>
                            <td>{{ $atividade->local?->nome ?? '-' }}</td>
                            <td>{{ $atividade->confirmados }}</td>
                            <td>{{ $atividade->presentes }}</td>
                            <td>
                                <a href="{{ route('admin.presencas.show', $atividade) }}">Lista</a> ·
                                <a href="{{ route('admin.presencas.qr', $atividade) }}">QR Code</a> ·
                                <a href="{{ route('admin.presencas.exportar', $atividade) }}">CSV</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</main>
@endsection
