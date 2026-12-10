<p>
    <label>Nome<br>
        <input type="text" name="nome" value="{{ old('nome', $edicao->nome ?? '') }}" maxlength="150" required>
    </label>
</p>
<p>
    <label>Ano<br>
        <input type="number" name="ano" value="{{ old('ano', $edicao->ano ?? date('Y')) }}" min="2000" max="2100" required>
    </label>
</p>
<p>
    <label>Data de início<br>
        <input type="date" name="data_inicio" value="{{ old('data_inicio', isset($edicao) ? $edicao->data_inicio->format('Y-m-d') : '') }}" required>
    </label>
</p>
<p>
    <label>Data de término<br>
        <input type="date" name="data_fim" value="{{ old('data_fim', isset($edicao) ? $edicao->data_fim->format('Y-m-d') : '') }}" required>
    </label>
</p>
<p>
    <label>Descrição<br>
        <textarea name="descricao" rows="5" cols="60">{{ old('descricao', $edicao->descricao ?? '') }}</textarea>
    </label>
</p>

<h2>Inscrições</h2>

<p>
    <label>Valor da inscrição (R$)<br>
        <input type="number" name="valor_inscricao" step="0.01" min="0"
               value="{{ old('valor_inscricao', $edicao->valor_inscricao ?? '0.00') }}">
    </label>
</p>
<p>
    <label>Limite de palestras por participante<br>
        <input type="number" name="limite_palestras" min="1" max="99"
               value="{{ old('limite_palestras', $edicao->limite_palestras ?? '') }}"
               placeholder="Deixe vazio para não limitar">
    </label>
</p>
<p>
    <label>Limite de minicursos por participante<br>
        <input type="number" name="limite_minicursos" min="1" max="99"
               value="{{ old('limite_minicursos', $edicao->limite_minicursos ?? '') }}"
               placeholder="Deixe vazio para não limitar">
    </label>
</p>

<h3>Alunos da Fatec</h3>
<p>
    <label>Início das inscrições<br>
        <input type="date" name="inscricao_inicio_fatec"
               value="{{ old('inscricao_inicio_fatec', isset($edicao) && $edicao->inscricao_inicio_fatec ? $edicao->inscricao_inicio_fatec->format('Y-m-d') : '') }}">
    </label>
</p>
<p>
    <label>Fim das inscrições<br>
        <input type="date" name="inscricao_fim_fatec"
               value="{{ old('inscricao_fim_fatec', isset($edicao) && $edicao->inscricao_fim_fatec ? $edicao->inscricao_fim_fatec->format('Y-m-d') : '') }}">
    </label>
</p>

<h3>Público externo</h3>
<p>
    <label>
        <input type="checkbox" name="inscricoes_externas_habilitadas" value="1"
            @checked(old('inscricoes_externas_habilitadas', $edicao->inscricoes_externas_habilitadas ?? false))>
        Habilitar inscrições para o público externo
    </label>
</p>
<p>
    <label>Início das inscrições<br>
        <input type="date" name="inscricao_inicio_externo"
               value="{{ old('inscricao_inicio_externo', isset($edicao) && $edicao->inscricao_inicio_externo ? $edicao->inscricao_inicio_externo->format('Y-m-d') : '') }}">
    </label>
</p>
<p>
    <label>Fim das inscrições<br>
        <input type="date" name="inscricao_fim_externo"
               value="{{ old('inscricao_fim_externo', isset($edicao) && $edicao->inscricao_fim_externo ? $edicao->inscricao_fim_externo->format('Y-m-d') : '') }}">
    </label>
</p>

<button type="submit" class="botao">Salvar</button>
<a href="{{ route('edicoes.index') }}">Cancelar</a>
