@extends('layouts.app')

@section('content')
<h2>Presenças</h2>

@if(session('success'))
    <p>{{ session('success') }}</p>
@endif

<div class="table-scroll">
<table>
    <thead>
        <tr>
            <th>Atividade</th>
            <th>Turno</th>
            <th>Data</th>
            <th>Presentes</th>
            <th>Ações</th>
        </tr>
    </thead>
    <tbody>
    @foreach($atividades as $atividade)
        <tr>
            <td>{{ $atividade->titulo }}</td>
            <td>{{ $atividade->turno_label }}</td>
            <td>
                {{ $atividade->data?->format('d/m/Y') }}
                {{ $atividade->horario }}
            </td>
            <td>{{ $atividade->presencas_count }}</td>
            <td>
                <a href="{{ route('presencas.show', $atividade) }}">Detalhes</a>
                <a href="{{ route('presencas.qrcode', $atividade) }}">QR compartilhado</a>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
@endsection
