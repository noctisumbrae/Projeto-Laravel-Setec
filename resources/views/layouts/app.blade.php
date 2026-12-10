<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Semana de Tecnologia')</title>
    <link rel="stylesheet" href="{{ asset('css/sistema.css') }}">
</head>
<body>
<header class="topo">
    <div class="container topo__conteudo">
        <a class="marca" href="{{ route('home') }}">SETEC <small>Fatec Presidente Prudente</small></a>

        <nav class="menu" aria-label="Menu principal">
            <a href="{{ route('programacao.index') }}" class="{{ request()->routeIs('programacao.*') ? 'ativo' : '' }}">Programação</a>

            @auth
                <a href="{{ route('inscricoes.index') }}" class="{{ request()->routeIs('inscricoes.*') ? 'ativo' : '' }}">Minhas inscrições</a>
                <a href="{{ route('presencas.minhas') }}" class="{{ request()->routeIs('presencas.*') ? 'ativo' : '' }}">Minhas presenças</a>
                <a href="{{ route('certificados.historico') }}" class="{{ request()->routeIs('certificados.*') ? 'ativo' : '' }}">Certificados</a>
                <a href="{{ route('perfil.edit') }}" class="{{ request()->routeIs('perfil.*') ? 'ativo' : '' }}">Meu perfil</a>

                @if(auth()->user()->ehAdmin())
                    <a href="{{ route('edicoes.index') }}" class="{{ request()->routeIs('edicoes.*') ? 'ativo' : '' }}">Edições</a>
                    <a href="{{ route('atividades.index') }}" class="{{ request()->routeIs('atividades.*') ? 'ativo' : '' }}">Atividades</a>
                    <a href="{{ route('locais.index') }}" class="{{ request()->routeIs('locais.*') ? 'ativo' : '' }}">Locais</a>
                    <a href="{{ route('speakers.index') }}" class="{{ request()->routeIs('speakers.*') ? 'ativo' : '' }}">Palestrantes</a>
                    <a href="{{ route('admin.presencas.index') }}" class="{{ request()->routeIs('admin.presencas.*') ? 'ativo' : '' }}">Presenças/QR</a>
                    <a href="{{ route('relatorios.index') }}" class="{{ request()->routeIs('relatorios.*') ? 'ativo' : '' }}">Relatórios</a>
                @endif

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="menu__sair">Sair ({{ Str::of(auth()->user()->name)->before(' ') }})</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="{{ request()->routeIs('login') ? 'ativo' : '' }}">Entrar</a>
                <a href="{{ route('participantes.create') }}" class="{{ request()->routeIs('participantes.*') ? 'ativo' : '' }}">Criar conta</a>
            @endauth
        </nav>
    </div>
</header>

<main class="container">
    @include('partials._mensagens')
    @yield('content')
</main>

<footer class="rodape">
    <div class="container">Fatec Presidente Prudente · Programação Web (Laravel) · Projeto integrador</div>
</footer>

@stack('scripts')

</body>
</html>
