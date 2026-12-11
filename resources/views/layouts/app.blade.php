<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Semana de Tecnologia')</title>
    <link rel="stylesheet" href="{{ asset('css/estilo.css') }}">
    @yield('head')
</head>
<body>
    <header class="cabecalho">
        <h1><a href="{{ url('/') }}">Semana de Tecnologia</a></h1>
        <nav class="menu" aria-label="Menu principal">
            <a href="{{ url('/programacao') }}">Programação</a>

            @auth
                <a href="{{ url('/inscricoes') }}">Minhas inscrições</a>
                <a href="{{ route('certificados.historico') }}">Meus certificados</a>
                <a href="{{ url('/meu-perfil') }}">Meu perfil</a>
                @if(auth()->user()->ehAdmin())
                    <a href="{{ route('edicoes.index') }}">Edições</a>
                    <a href="{{ route('atividades.index') }}">Atividades</a>
                    <a href="{{ route('locais.index') }}">Locais</a>
                    <a href="{{ url('/admin/presencas') }}">Presenças</a>
                @endif
                <form method="POST" action="{{ url('/logout') }}">
                    @csrf
                    <button type="submit" class="menu__sair">Sair ({{ Str::of(auth()->user()->name)->before(' ') }})</button>
                </form>
            @else
                <a href="{{ url('/login') }}">Entrar</a>
                <a href="{{ url('/cadastro') }}">Criar conta</a>
            @endauth
        </nav>
    </header>

    <main>
        @include('partials._mensagens')
        @yield('content')
    </main>

<footer class="rodape">
    <div class="container">Fatec Presidente Prudente · Programação Web (Laravel) · Projeto integrador</div>
</footer>

@stack('scripts')

</body>
</html>
