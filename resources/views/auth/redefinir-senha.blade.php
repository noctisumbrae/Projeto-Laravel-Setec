@extends('layouts.app')

@section('title', 'Nova senha')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/autenticacao.css') }}">
@endpush

@section('content')
    <div class="auth-layout">
        @include('auth._lateral')

        <section class="auth-panel" aria-labelledby="auth-title">
            <div class="auth-card">
                <a class="auth-back" href="{{ route('login') }}">← Voltar para entrar</a>
                <h2 id="auth-title">Crie uma nova senha</h2>
                <p class="auth-intro">Escolha uma senha segura com pelo menos oito caracteres.</p>

                @if ($errors->any())
                    <div class="auth-alert auth-alert--error" role="alert">
                        <ul>
                            @foreach ($errors->all() as $erro)
                                <li>{{ $erro }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form class="auth-form" action="{{ route('password.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="campo {{ $errors->has('email') ? 'campo--erro' : '' }}">
                        <label for="email">E-mail</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $email) }}"
                               autocomplete="email" placeholder="voce@exemplo.com" required autofocus>
                        @error('email') <div class="campo__erro">{{ $message }}</div> @enderror
                    </div>

                    <div class="campo {{ $errors->has('password') ? 'campo--erro' : '' }}">
                        <label for="password">Nova senha</label>
                        <input type="password" id="password" name="password" autocomplete="new-password"
                               placeholder="Mínimo de 8 caracteres" required>
                        @error('password') <div class="campo__erro">{{ $message }}</div> @enderror
                    </div>

                    <div class="campo {{ $errors->has('password_confirmation') ? 'campo--erro' : '' }}">
                        <label for="password_confirmation">Confirme a nova senha</label>
                        <input type="password" id="password_confirmation" name="password_confirmation"
                               autocomplete="new-password" placeholder="Digite a senha novamente" required>
                        @error('password_confirmation') <div class="campo__erro">{{ $message }}</div> @enderror
                    </div>

                    <button type="submit">Salvar nova senha</button>
                </form>
            </div>
        </section>
    </div>
@endsection
