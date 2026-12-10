@extends('layouts.app')

@section('content')
<h2>Presenças: {{ $atividade->titulo }}</h2>

<a href="{{ route('presencas.exportar', $atividade) }}">Exportar CSV</a>

@if(session('success'))
    <p>{{ session('success') }}</p>
@endif
@if(session('error'))
    <p>{{ session('error') }}</p>
@endif

<h3>Presentes ({{ $presencas->count() }})</h3>
<ul>
@forelse($presencas as $presenca)
    <li>
        {{ $presenca->participante->name }}
        - {{ $presenca->tipo === 'manual' ? 'Manual' : 'QR Code' }}
        - {{ $presenca->registrada_em->format('d/m/Y H:i') }}
    </li>
@empty
    <li>Nenhum participante presente.</li>
@endforelse
</ul>

<h3>Ausentes ({{ $ausentes->count() }})</h3>
@foreach($ausentes as $ausente)
    <article>
        <strong>{{ $ausente->name }}</strong>
        <form method="POST" action="{{ route('presencas.manual', $atividade) }}">
            @csrf
            <input type="hidden" name="user_id" value="{{ $ausente->id }}">
            <input type="text" name="justificativa" minlength="5" required placeholder="Justificativa">
            <button type="submit">Registrar manualmente</button>
        </form>
    </article>
@endforeach
@endsection
