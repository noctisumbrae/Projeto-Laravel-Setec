@extends('layouts.app')

@section('title', 'Detalhes da inscrição')

@section('content')
    <div class="container">
        <h1>Detalhes da inscrição</h1>
        <p>{{ $inscricao->edicao->nome }} ({{ $inscricao->edicao->ano }})</p>
        <p>Status: <strong>{{ $inscricao->rotulo_status }}</strong></p>

        <h2>Atividades ({{ $atividades->count() }})</h2>
        @forelse($atividades as $atividade)
            @php($statusAtividade = \App\Models\Inscricao::apresentacaoStatusAtividade($atividade->pivot->status))
            <article>
                <h3>{{ $atividade->titulo }}</h3>
                <p>
                    {{ $atividade->rotulo_tipo }} · {{ $atividade->inicio->format('d/m/Y H:i') }}
                    · {{ $atividade->local->nome }}
                </p>
                <p>{{ $statusAtividade[0] }}</p>
            </article>
        @empty
            <p>Nenhuma atividade selecionada.</p>
        @endforelse

        @if($inscricao->editavel())
            <p><a href="{{ route('inscricoes.atividades.edit', $inscricao) }}">Escolher ou alterar atividades</a></p>
        @endif
        <p><a href="{{ route('inscricoes.index') }}">Voltar às minhas inscrições</a></p>
    </div>
@endsection
