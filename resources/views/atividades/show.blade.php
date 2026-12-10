@extends('layouts.app')

@section('title', 'Detalhes da atividade')

@section('content')
<section class="container">
    <h1>Detalhes da atividade</h1>

    <p><strong>Título:</strong> {{ $atividade->titulo }}</p>
    <p><strong>Descrição:</strong> {{ $atividade->descricao }}</p>
    <p><strong>Tipo:</strong> {{ $atividade->tipo_label }}</p>
    <p><strong>Edição:</strong> {{ $atividade->edicao?->nome ?? 'Não informada' }}</p>
    <p><strong>Turno:</strong> {{ $atividade->turno_label }}</p>
    <p><strong>Responsável:</strong> {{ $atividade->responsavel }}</p>
    <p><strong>Data:</strong> {{ $atividade->data->format('d/m/Y') }}</p>
    <p><strong>Horário:</strong> {{ substr($atividade->horario, 0, 5) }}</p>
    <p><strong>Duração:</strong> {{ $atividade->duracao }} minutos</p>
    <p><strong>Capacidade:</strong> {{ $atividade->capacidade }} pessoas</p>
    <p><strong>Local:</strong> {{ $atividade->local?->nome ?? 'Não informado' }}</p>

    @if ($podeGerarQr)
        <a href="{{ route('presencas.qr.participante', $atividade) }}">Abrir meu QR de presença</a>
    @endif

    @auth
        @if (auth()->user()->ehAdmin())
            <p><a href="{{ route('presencas.show', $atividade) }}">Controlar presenças</a></p>
        @endif
    @endauth

    <a href="{{ route('atividades.edit', $atividade) }}">Editar</a>
    <a href="{{ route('atividades.index') }}">Voltar</a>
</section>
@endsection
