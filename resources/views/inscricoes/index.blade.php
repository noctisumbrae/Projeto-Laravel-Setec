@extends('layouts.app')

@section('title', 'Minhas inscrições')

@section('content')
    <div class="container">
        <h1>Minhas inscrições</h1>

        @forelse($inscricoes as $inscricao)
            <article>
                <h2>{{ $inscricao->edicao->nome }} ({{ $inscricao->edicao->ano }})</h2>
                <p>Status: <strong>{{ $inscricao->rotulo_status }}</strong></p>
                <p>Atividades selecionadas: {{ $inscricao->atividades_count }}</p>
                <a href="{{ route('inscricoes.show', $inscricao) }}">Ver inscrição</a>
            </article>
        @empty
            <p>Você ainda não possui inscrições.</p>
        @endforelse

        {{ $inscricoes->links() }}

        @if($inscricoes->isEmpty())
            <p><a href="{{ route('inscricoes.create') }}">Consultar inscrições da edição vigente</a></p>
        @endif
    </div>
@endsection
