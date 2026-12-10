@extends('layouts.app')

@section('title', 'Recuperar senha')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/autenticacao.css') }}">
@endpush

@section('content')
    <div class="auth-layout">
        @include('auth._lateral')

        <section class="auth-panel" aria-labelledby="auth-title">
            <div class="auth-card">
                <a class="auth-back" href="{{ route('login') }}">← Voltar para entrar</a>
                <h2 id="auth-title">Recupere sua senha</h2>
                <p class="auth-intro">Informe o e-mail usado no cadastro. Enviaremos um link para criar uma nova senha.</p>

                @if (session('sucesso'))
                    <div class="auth-alert auth-alert--success" role="status">{{ session('sucesso') }}</div>
                @endif

                @if ($errors->any())
                    <div class="auth-alert auth-alert--error" role="alert">
                        <ul>
                            @foreach ($errors->all() as $erro)
                                <li>{{ $erro }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form class="auth-form" action="{{ route('password.email') }}" method="POST">
                    @csrf
                    <div class="campo {{ $errors->has('email') ? 'campo--erro' : '' }}">
                        <label for="email">E-mail cadastrado</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                               autocomplete="email" placeholder="voce@exemplo.com" required autofocus>
                        @error('email') <div class="campo__erro">{{ $message }}</div> @enderror
                    </div>

                    <div class="auth-actions">
                        <button type="submit">Enviar link de recuperação</button>
                        <a class="auth-submit auth-secondary" href="{{ route('login') }}">Cancelar</a>
                    </div>
                </form>
            </div>
        </section>
    </div>
@endsection
