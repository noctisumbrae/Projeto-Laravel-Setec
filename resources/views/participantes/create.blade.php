@extends('layouts.app')

@section('title', 'Criar conta')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/autenticacao.css') }}">
@endpush

@section('content')
    <div class="auth-layout">
        @include('auth._lateral')

        <section class="auth-panel" aria-labelledby="auth-title">
            <div class="auth-card">
                <a class="auth-back" href="{{ route('login') }}">← Já tem conta? Entre</a>
                <h2 id="auth-title">Crie sua conta</h2>
                <p class="auth-intro">Cadastre-se como aluno da Fatec ou participante externo para acompanhar as atividades.</p>

                @if ($errors->any())
                    <div class="auth-alert auth-alert--error" role="alert">
                        Não foi possível criar sua conta. Confira os campos destacados abaixo.
                    </div>
                @endif

                <form class="auth-form" action="{{ route('participantes.store') }}" method="POST">
                    @csrf

                    @include('participantes._campos')

                    <div class="campo {{ $errors->has('cpf') ? 'campo--erro' : '' }}">
                        <label for="cpf">CPF</label>
                        <input type="text" id="cpf" name="cpf" value="{{ old('cpf') }}"
                               placeholder="000.000.000-00" inputmode="numeric" autocomplete="off" required>
                        @error('cpf') <div class="campo__erro">{{ $message }}</div> @enderror
                    </div>

                    <div class="dois">
                        <div class="campo {{ $errors->has('password') ? 'campo--erro' : '' }}">
                            <label for="password">Senha</label>
                            <input type="password" id="password" name="password" autocomplete="new-password"
                                   placeholder="Mínimo de 8 caracteres" required>
                            <div class="campo__ajuda">Use pelo menos 8 caracteres.</div>
                            @error('password') <div class="campo__erro">{{ $message }}</div> @enderror
                        </div>

                        <div class="campo {{ $errors->has('password_confirmation') ? 'campo--erro' : '' }}">
                            <label for="password_confirmation">Confirme a senha</label>
                            <input type="password" id="password_confirmation" name="password_confirmation"
                                   autocomplete="new-password" placeholder="Digite novamente" required>
                            @error('password_confirmation') <div class="campo__erro">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="auth-actions">
                        <button type="submit">Criar minha conta</button>
                        <a class="auth-submit auth-secondary" href="{{ route('home') }}">Cancelar</a>
                    </div>
                </form>
            </div>
        </section>
    </div>
@endsection
