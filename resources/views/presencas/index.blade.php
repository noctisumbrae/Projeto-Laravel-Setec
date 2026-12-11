@extends('layouts.app')

@section('title', 'Presenças')

@section('content')
<section class="container presencas">
    <h1>Presenças</h1>
    <div class="table-scroll presencas__tabela">
        <table>
            <thead>
                <tr>
                    <th>Atividade</th>
                    <th>Início</th>
                    <th>Presentes</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
            @forelse($atividades as $atividade)
                <tr>
                    <td>{{ $atividade->titulo }}</td>
                    <td>{{ $atividade->inicio?->format('d/m/Y H:i') }}</td>
                    <td>{{ $atividade->presencas_count }}</td>
                    <td class="presencas__acoes">
                        <a href="{{ route('presencas.show', $atividade) }}">Detalhes</a>
                        <a href="{{ route('presencas.qrcode', $atividade) }}">QR compartilhado</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">Nenhuma atividade cadastrada.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
