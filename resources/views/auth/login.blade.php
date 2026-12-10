@extends('layouts.app')

@section('title', 'Entrar')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/autenticacao.css') }}">
@endpush

@section('content')
    <div class="auth-layout">
        @include('auth._lateral')

        <section class="auth-panel" aria-labelledby="auth-title">
            <div class="auth-card">
                <a class="auth-back" href="{{ route('home') }}">← Voltar ao início</a>
                <h2 id="auth-title">Boas-vindas</h2>
                <p class="auth-intro">Entre como administrador ou aluno/participante para continuar.</p>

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

                <form class="auth-form" action="{{ route('login.store') }}" method="POST">
                    @csrf

                    <div class="campo {{ $errors->has('email') ? 'campo--erro' : '' }}">
                        <label for="email">E-mail</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                               autocomplete="email" placeholder="voce@exemplo.com" required autofocus>
                        @error('email') <div class="campo__erro">{{ $message }}</div> @enderror
                    </div>

                    <div class="campo {{ $errors->has('password') ? 'campo--erro' : '' }}">
                        <label for="password">Senha</label>
                        <input type="password" id="password" name="password"
                               autocomplete="current-password" placeholder="Digite sua senha" required>
                        @error('password') <div class="campo__erro">{{ $message }}</div> @enderror
                    </div>

                    <div class="campo campo--linha">
                        <input type="checkbox" id="lembrar" name="lembrar" value="1" @checked(old('lembrar'))>
                        <label for="lembrar">Manter conectado</label>
                    </div>

                    <button class="auth-submit" type="submit">Entrar na minha conta</button>
                </form>

                <div class="auth-links">
                    <a href="{{ route('password.request') }}">Esqueci minha senha</a>
                    <span>Não tem conta? <a href="{{ route('participantes.create') }}">Cadastre-se</a></span>
                </div>
            </div>
        </section>
    </div>
@endsection
