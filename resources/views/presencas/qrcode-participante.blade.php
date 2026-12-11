@extends('layouts.app')

@section('title', 'Meu QR de presença')

@section('head')
<meta http-equiv="refresh" content="{{ $refreshIn }}">
@endsection

@section('content')
<section class="container presencas presencas__qr">
    <h1>Meu QR de presença</h1>
    <h2>{{ $atividade->titulo }}</h2>
    <p>Mostre este QR para a equipe. Ele será renovado em
        <strong id="qr-countdown" data-seconds="{{ $refreshIn }}">
            {{ sprintf('%02d:%02d', intdiv($refreshIn, 60), $refreshIn % 60) }}
        </strong>.
    </p>
    <div class="qr-code presencas__qr-imagem" aria-label="QR individual de presença">{!! $qrcode !!}</div>

    <details>
        <summary>Problemas para ler o QR?</summary>
        <p>Peça à equipe para digitar este código:</p>
        <code class="qr-token presencas__token">{{ $token }}</code>
    </details>

    <p><a href="{{ route('programacao.show', $atividade) }}">Voltar para a atividade</a></p>
</section>
@endsection

@push('scripts')
<script>
    (function () {
        const contador = document.getElementById('qr-countdown');
        if (!contador) return;

        let segundos = Number(contador.dataset.seconds);
        const atualizar = function () {
            const minutos = Math.floor(segundos / 60);
            const restantes = segundos % 60;
            contador.textContent = String(minutos).padStart(2, '0') + ':' + String(restantes).padStart(2, '0');
        };

        atualizar();
        const intervalo = window.setInterval(function () {
            segundos -= 1;
            if (segundos <= 0) {
                window.clearInterval(intervalo);
                contador.textContent = '00:00';
                window.location.reload();
                return;
            }
            atualizar();
        }, 1000);
    })();
</script>
@endpush
