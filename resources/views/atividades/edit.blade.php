
@extends('layouts.app')

@section('title', 'Editar Atividade')

@section('content')
<section class="container">
    <h1>Editar Atividade</h1>

    <p>Atualize os dados da palestra ou minicurso.</p>

    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $erro)
                <li>{{ $erro }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('atividades.update', $atividade) }}" method="POST">
        @csrf
        @method('PUT')

        <label for="edicao_id">Edição do evento:</label>
        <select id="edicao_id" name="edicao_id" required>
            @foreach ($edicoes as $edicao)
                <option value="{{ $edicao->id }}"
                    @selected(old('edicao_id', $atividade->edicao_id) == $edicao->id)>
                    {{ $edicao->nome }} ({{ $edicao->ano }})
                </option>
            @endforeach
        </select>

        <label for="turno">Turno:</label>
        <select id="turno" name="turno" required>
            <option value="">Selecione manhã, tarde ou noite</option>
            <option value="manha" @selected(old('turno', $atividade->turno) === 'manha')>Manhã</option>
            <option value="tarde" @selected(old('turno', $atividade->turno) === 'tarde')>Tarde</option>
            <option value="noite" @selected(old('turno', $atividade->turno) === 'noite')>Noite</option>
        </select>

        <label for="titulo">Título:</label>
        <input type="text" id="titulo" name="titulo"
            value="{{ old('titulo', $atividade->titulo) }}" required>

        <label for="descricao">Descrição:</label>
        <textarea id="descricao" name="descricao" required>{{ old('descricao', $atividade->descricao) }}</textarea>

        <label for="tipo">Tipo:</label>
        <select id="tipo" name="tipo" required>
            <option value="palestra" @selected(old('tipo', $atividade->tipo) == 'palestra')>
                Palestra
            </option>
            <option value="minicurso" @selected(old('tipo', $atividade->tipo) == 'minicurso')>
                Minicurso
            </option>
        </select>

        <label for="responsavel">Responsável:</label>
        <input type="text" id="responsavel" name="responsavel"
            value="{{ old('responsavel', $atividade->responsavel) }}" required>

        <label for="data">Data:</label>
        <input type="date" id="data" name="data"
            value="{{ old('data', $atividade->data->format('Y-m-d')) }}" required>

        <label for="horario">Horário:</label>
        <input type="time" id="horario" name="horario"
            value="{{ old('horario', substr($atividade->horario, 0, 5)) }}" required>

        <label for="duracao">Duração (minutos):</label>
        <input type="number" id="duracao" name="duracao" min="1"
            value="{{ old('duracao', $atividade->duracao) }}" required>

        <label for="capacidade">Capacidade:</label>
        <input type="number" id="capacidade" name="capacidade" min="1"
            value="{{ old('capacidade', $atividade->capacidade) }}" required>

        <label for="local_id">Local:</label>
        <select id="local_id" name="local_id" required>
            @foreach ($locais as $local)
                <option value="{{ $local->id }}"
                    @selected(old('local_id', $atividade->local_id) == $local->id)>
                    {{ $local->nome }} ({{ $local->capacidade }} pessoas)
                </option>
            @endforeach
        </select>

        <label for="presenca_inicio">Início do período de presença:</label>
        <input type="datetime-local" id="presenca_inicio" name="presenca_inicio"
            value="{{ old('presenca_inicio', optional($atividade->presenca_inicio)->format('Y-m-d\TH:i')) }}">

        <label for="presenca_fim">Fim do período de presença:</label>
        <input type="datetime-local" id="presenca_fim" name="presenca_fim"
            value="{{ old('presenca_fim', optional($atividade->presenca_fim)->format('Y-m-d\TH:i')) }}">

        <button type="submit">Salvar Alterações</button>

        <a href="{{ route('atividades.index') }}">
            Voltar
        </a>
    </form>
</section>
@endsection
