@extends('layouts.app')

@section('content')
<h2>QR Code: {{ $atividade->titulo }}</h2>

<div>{!! $qrcode !!}</div>
<p><a href="{{ $url }}">{{ $url }}</a></p>

<form method="POST" action="{{ route('presencas.qrcode.regenerar', $atividade) }}">
    @csrf
    <button type="submit">Regenerar QR Code</button>
</form>
@endsection
