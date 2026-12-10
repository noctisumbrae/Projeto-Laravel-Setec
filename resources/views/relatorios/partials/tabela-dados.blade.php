<div class="cartao tabela-wrap mt">
    <table>
        <thead>
            <tr>
                @foreach ($colunas as $coluna)
                    <th>{{ $coluna['titulo'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($linhas as $linha)
                <tr>
                    @foreach ($colunas as $coluna)
                        <td>{{ data_get($linha, $coluna['campo']) ?? '-' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($colunas) }}" class="vazio">Nenhum registro encontrado.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
