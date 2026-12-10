@extends('layouts.app')

@section('title', 'Minhas presenças')

@section('content')
    <h1>Minhas presenças</h1>
    <p class="texto-suave">Somente atividades com vaga confirmada aparecem aqui.</p>

    @if($vinculos->isEmpty())
        <div class="cartao vazio mt">
            <p>Você ainda não possui vagas confirmadas.</p>
        </div>
    @else
        <div class="tabela-wrap mt">
            <table>
                <thead>
                    <tr>
                        <th>Atividade</th>
                        <th>Edição</th>
                        <th>Quando</th>
                        <th>Local</th>
                        <th>Presença</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($vinculos as $vinculo)
                        <tr>
                            <td>{{ $vinculo->atividade->titulo }}</td>
                            <td>{{ $vinculo->atividade->edicao?->nome ?? '-' }}</td>
                            <td>{{ $vinculo->atividade->inicio->format('d/m/Y H:i') }}</td>
                            <td>{{ $vinculo->atividade->local?->nome ?? '-' }}</td>
                            <td>
                                @if($vinculo->presenca?->presente)
                                    <span class="selo selo--verde">Presente</span>
                                @else
                                    <span class="selo selo--cinza">Não registrada</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
