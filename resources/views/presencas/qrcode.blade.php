@extends('layouts.app')

@section('head')
<meta http-equiv="refresh" content="{{ $refreshIn }}">
@endsection

@section('content')
<h2>QR Code: {{ $atividade->titulo }}</h2>
<p>Este QR Code muda a cada 60 segundos. Atualize a tela caso ele expire.</p>

<div class="qr-code">{!! $qrcode !!}</div>
<p><a href="{{ $url }}">{{ $url }}</a></p>

<form method="POST" action="{{ route('presencas.qrcode.regenerar', $atividade) }}">
    @csrf
    <button type="submit">Regenerar QR Code</button>
</form>
@endsection
