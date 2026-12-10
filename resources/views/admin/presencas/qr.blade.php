@extends('layouts.app')

@section('title', 'QR Code da atividade')

@section('content')
<main class="container">
    <p><a href="{{ route('admin.presencas.index') }}">&larr; Presenças e QR Codes</a></p>

    <div class="cartao cartao--estreito" style="text-align:center">
        <h1>{{ $atividade->titulo }}</h1>
        <p class="texto-suave">
            {{ $atividade->inicio->format('d/m/Y H:i') }} ·
            {{ $atividade->local?->nome ?? '-' }}
        </p>

        <div class="mt" style="background:#fff;display:inline-block;padding:1rem;border:1px solid var(--borda);border-radius:var(--raio)">
            {!! $svg !!}
        </div>

        <p class="campo__ajuda mt">
            Peça para o participante escanear o código com o celular.
            Ele precisa estar logado e ter vaga confirmada na atividade.
        </p>

        <p class="texto-suave" style="word-break:break-all">
            <strong>Link:</strong> {{ $url }}
        </p>

        <div class="acoes mt" style="justify-content:center">
            <button type="button" class="botao botao--claro" onclick="window.print()">Imprimir</button>
            <a class="botao botao--claro" href="{{ route('admin.presencas.show', $atividade) }}">Lista de presença</a>

            <form method="POST" action="{{ route('admin.presencas.regenerar', $atividade) }}"
                  onsubmit="return confirm('Gerar um novo token? Os QR Codes antigos deixarão de funcionar.');">
                @csrf
                <button type="submit" class="botao">Regenerar token</button>
            </form>
        </div>
    </div>
</main>
@endsection
