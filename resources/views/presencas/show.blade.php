@extends('layouts.app')

@section('title', 'Presenças da atividade')

@section('content')
<section class="container presencas">
    <h1>Presenças: {{ $atividade->titulo }}</h1>
    <p>{{ $atividade->inicio?->format('d/m/Y H:i') }}</p>
    <p><a class="botao botao--claro" href="{{ route('presencas.exportar', $atividade) }}">Exportar CSV</a></p>

    <section class="cartao presencas__scanner">
        <h2>Registrar pelo QR individual</h2>
        <form class="presencas__form" method="POST" action="{{ route('presencas.qr.registrar-participante', $atividade) }}">
            @csrf
            <label for="token-qr">Código do QR</label>
            <input id="token-qr" name="token" type="text" maxlength="160" autocomplete="off" required>
            <button type="submit">Registrar presença</button>
        </form>
    </section>

    <h2>Presentes ({{ $presencas->count() }})</h2>
    <ul class="presencas__lista presencas__lista--presentes">
        @forelse($presencas as $presenca)
            <li>
                {{ $presenca->participante?->name ?? 'Participante removido' }}
                - {{ $presenca->tipo === 'manual' ? 'Manual' : 'QR Code' }}
                - {{ $presenca->registrada_em->format('d/m/Y H:i') }}
            </li>
        @empty
            <li>Nenhum participante presente.</li>
        @endforelse
    </ul>

    <h2>Ausentes ({{ $ausentes->count() }})</h2>
    @foreach($ausentes as $inscricao)
        <article class="cartao presencas__ausente">
            <strong>{{ $inscricao->user?->name ?? 'Participante removido' }}</strong>
            <form class="presencas__form" method="POST" action="{{ route('presencas.manual', $atividade) }}">
                @csrf
                <input type="hidden" name="user_id" value="{{ $inscricao->user_id }}">
                <input type="text" name="justificativa" minlength="5" required placeholder="Justificativa">
                <button type="submit">Registrar manualmente</button>
            </form>
        </article>
    @endforeach
</section>
@endsection
