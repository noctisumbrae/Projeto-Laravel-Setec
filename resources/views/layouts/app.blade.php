
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Semana de Tecnologia')</title>
    @yield('head')
    <link rel="stylesheet" href="{{ asset('css/estilo.css') }}">
    @stack('styles')
</head>
<body>
    <header class="cabecalho">
        <h1>Semana de Tecnologia</h1>

        <nav class="menu">
            <a href="{{ route('locais.index') }}">
                Locais
            </a>

            <a href="{{ route('atividades.index') }}">
                Palestras e Minicursos
            </a>

            @auth
                @if(auth()->user()->ehAdmin())
                    <a href="{{ route('presencas.index') }}">
                        Presenças
                    </a>
                @endif
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit">Sair ({{ auth()->user()->name }})</button>
                </form>
            @else
                <a href="{{ route('login') }}">Entrar</a>
                <a href="{{ route('participantes.create') }}">Criar conta</a>
            @endauth
        </nav>
    </header>

    <main>
        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>
