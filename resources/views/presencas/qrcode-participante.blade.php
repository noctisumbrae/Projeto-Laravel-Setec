@extends('layouts.app')

@section('title', 'Meu QR de presença')

@section('head')
    <meta http-equiv="refresh" content="{{ $refreshIn }}">
@endsection

@section('content')
<section class="container">
    <h1>Meu QR de presença</h1>
    <h2>{{ $atividade->titulo }}</h2>
    <p>{{ $atividade->data->format('d/m/Y') }} - {{ substr($atividade->horario, 0, 5) }} - {{ $atividade->turno_label }}</p>
    <p>Mostre este QR para a equipe. Ele é individual e atualiza automaticamente a cada 60 segundos.</p>

    <div class="qr-code" aria-label="QR individual de presença">
        {!! $qrcode !!}
    </div>

    <details>
        <summary>Problemas para ler o QR?</summary>
        <p>Peça à equipe para digitar este código na tela de controle de presenças:</p>
        <code class="qr-token">{{ $token }}</code>
    </details>

    <p><a href="{{ route('atividades.show', $atividade) }}">Voltar para a atividade</a></p>
</section>
@endsection
