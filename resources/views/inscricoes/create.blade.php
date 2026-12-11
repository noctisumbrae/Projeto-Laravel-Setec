@extends('layouts.app')

@section('title', 'Nova inscrição')

@section('content')
    <div class="container">
        <h1>Nova inscrição</h1>
        <p>{{ $edicao->nome }} ({{ $edicao->ano }})</p>

        @if($motivo)
            <p role="status">{{ $motivo }}</p>
        @else
            <p>Continue para criar sua inscrição e escolher as atividades.</p>
            <form action="{{ route('inscricoes.store') }}" method="POST">
                @csrf
                <button type="submit">Continuar</button>
            </form>
        @endif

        <a href="{{ route('programacao.index') }}">Ver programação</a>
    </div>
@endsection
