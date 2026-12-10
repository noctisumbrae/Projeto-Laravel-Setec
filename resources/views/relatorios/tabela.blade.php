@extends('layouts.app')

@section('title', $titulo)

@section('content')
    <p><a href="{{ route('relatorios.index') }}">&larr; Voltar aos relatórios</a></p>

    <div class="cabecalho-secao">
        <h1>{{ $titulo }}</h1>
    </div>

    <p class="texto-suave">{{ $descricao }}</p>

    <form method="GET" action="{{ url()->current() }}" class="cartao">
        <div class="grade grade--3">
            <div class="campo">
                <label for="busca">Pesquisar</label>
                <input type="text" id="busca" name="busca" value="{{ $busca }}" placeholder="Pesquisar no relatório...">
            </div>

            @if($temEdicao)
                <div class="campo">
                    <label for="edicao">Edição</label>
                    <select id="edicao" name="edicao">
                        <option value="">Todas as edições</option>
                        @foreach($opcoesEdicoes as $opcao)
                            <option value="{{ $opcao }}" @selected($filtros['edicao'] === $opcao)>{{ $opcao }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if($temAtividade)
                <div class="campo">
                    <label for="atividade">Atividade</label>
                    <select id="atividade" name="atividade">
                        <option value="">Todas as atividades</option>
                        @foreach($opcoesAtividades as $opcao)
                            <option value="{{ $opcao }}" @selected($filtros['atividade'] === $opcao)>{{ $opcao }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if($campoSituacao !== null)
                <div class="campo">
                    <label for="situacao">Situação</label>
                    <select id="situacao" name="situacao">
                        <option value="">Todas as situações</option>
                        @foreach($opcoesSituacoes as $opcao)
                            <option value="{{ $opcao }}" @selected($filtros['situacao'] === $opcao)>{{ $opcao }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if($campoData !== null)
                <div class="campo">
                    <label for="data_inicio">Data inicial</label>
                    <input type="date" id="data_inicio" name="data_inicio" value="{{ $filtros['data_inicio'] }}">
                </div>

                <div class="campo">
                    <label for="data_fim">Data final</label>
                    <input type="date" id="data_fim" name="data_fim" value="{{ $filtros['data_fim'] }}">
                </div>
            @endif
        </div>

        <div class="acoes">
            <button type="submit" class="botao">Filtrar</button>
            <button type="submit" name="exportar" value="csv" class="botao botao--claro">Exportar CSV</button>
            <a class="botao botao--claro" href="{{ url()->current() }}">Limpar</a>
        </div>
    </form>

    @include('relatorios.partials.tabela-dados')
@endsection
