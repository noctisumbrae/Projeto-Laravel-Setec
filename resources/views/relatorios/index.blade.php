@extends('layouts.app')

@section('title', 'Relatórios')

@section('content')
    <div class="cabecalho-secao">
        <h1>Relatórios administrativos</h1>
    </div>

    <p class="texto-suave">Selecione o relatório que deseja consultar. Todos podem ser filtrados e exportados em CSV.</p>

    <div class="grade grade--3 mt">
        <a class="cartao" style="text-decoration:none;color:inherit" href="{{ route('relatorios.inscricoes') }}">
            <h2>Inscrições</h2>
            <p class="texto-suave">Participantes inscritos, atividades escolhidas e situação.</p>
        </a>

        <a class="cartao" style="text-decoration:none;color:inherit" href="{{ route('relatorios.atividades') }}">
            <h2>Atividades</h2>
            <p class="texto-suave">Palestras e minicursos cadastrados na programação.</p>
        </a>

        <a class="cartao" style="text-decoration:none;color:inherit" href="{{ route('relatorios.presencas') }}">
            <h2>Presenças</h2>
            <p class="texto-suave">Comparecimento registrado por QR Code ou pela administração.</p>
        </a>

        <a class="cartao" style="text-decoration:none;color:inherit" href="{{ route('relatorios.carga-horaria') }}">
            <h2>Carga horária</h2>
            <p class="texto-suave">Horas acumuladas somente em atividades com presença confirmada.</p>
        </a>

        <a class="cartao" style="text-decoration:none;color:inherit" href="{{ route('relatorios.certificados') }}">
            <h2>Certificados</h2>
            <p class="texto-suave">Certificados emitidos e códigos de validação.</p>
        </a>

        <a class="cartao" style="text-decoration:none;color:inherit" href="{{ route('relatorios.ocupacao') }}">
            <h2>Ocupação</h2>
            <p class="texto-suave">Vagas confirmadas e disponíveis em cada atividade.</p>
        </a>
    </div>
@endsection
