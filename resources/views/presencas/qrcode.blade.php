@extends('layouts.app')

@section('title', 'QR Code de presença')

@section('head')
<meta http-equiv="refresh" content="{{ $refreshIn }}">
@endsection

@section('content')
<section class="container presencas presencas__qr">
    <h1>QR Code: {{ $atividade->titulo }}</h1>
    <p class="presencas__temporizador">
        O QR Code será renovado em
        <strong id="qr-countdown" data-seconds="{{ $refreshIn }}">
            {{ sprintf('%02d:%02d', intdiv($refreshIn, 60), $refreshIn % 60) }}
        </strong>
    </p>
    <div class="qr-code presencas__qr-imagem">{!! $qrcode !!}</div>
    <p class="presencas__qr-link"><a href="{{ $url }}">{{ $url }}</a></p>

    <form class="presencas__form" method="POST" action="{{ route('presencas.qrcode.regenerar', $atividade) }}">
        @csrf
        <button type="submit">Regenerar QR Code</button>
    </form>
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
