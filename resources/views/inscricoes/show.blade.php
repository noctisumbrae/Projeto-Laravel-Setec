@extends('layouts.app')

@section('title', 'Detalhes da inscrição')

@section('content')
    <p><a href="{{ route('inscricoes.index') }}">&larr; Minhas inscrições</a></p>

    <div class="cartao">
        <h1>Inscrição #{{ $inscricao->id }}</h1>

        <div class="grade grade--3 mt">
            <div>
                <div class="dado__rotulo">Edição</div>
                <div class="dado__valor">{{ $inscricao->edicao?->nome ?? '-' }}</div>
            </div>
            <div>
                <div class="dado__rotulo">Situação</div>
                <div class="dado__valor">
                    <span class="selo {{ $inscricao->classe_status }}">{{ $inscricao->rotulo_status }}</span>
                </div>
            </div>
            <div>
                <div class="dado__rotulo">Criada em</div>
                <div class="dado__valor">{{ $inscricao->created_at?->format('d/m/Y H:i') ?? '-' }}</div>
            </div>
        </div>

        @if($inscricao->editavel())
            <div class="alerta alerta--aviso mt">
                Sua inscrição aguarda a confirmação do pagamento.
                Você pode alterar as atividades escolhidas enquanto ela estiver pendente.
            </div>
        @elseif($inscricao->status === \App\Models\Inscricao::CONFIRMADA)
            <div class="alerta alerta--sucesso mt">
                Pagamento confirmado! Suas vagas estão garantidas.
            </div>
        @endif

        <h2 class="mt">Atividades escolhidas</h2>

        @if($atividades->isEmpty())
            <div class="cartao vazio"><p>Nenhuma atividade selecionada.</p></div>
        @else
            <div class="tabela-wrap mt">
                <table>
                    <thead>
                        <tr>
                            <th>Atividade</th>
                            <th>Tipo</th>
                            <th>Quando</th>
                            <th>Local</th>
                            <th>Vaga</th>
                            <th>Presença</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($atividades as $atividade)
                            @php
                                $status = $atividade->pivot->status;
                                [$rotuloVaga, $classeVaga] = \App\Models\Inscricao::apresentacaoStatusAtividade($status);
                                $presente = $presencas->get($atividade->id)?->presenca?->presente;
                            @endphp
                            <tr>
                                <td>{{ $atividade->titulo }}</td>
                                <td>{{ $atividade->rotulo_tipo }}</td>
                                <td>{{ $atividade->inicio->format('d/m/Y H:i') }}</td>
                                <td>{{ $atividade->local?->nome ?? '-' }}</td>
                                <td><span class="selo {{ $classeVaga }}">{{ $rotuloVaga }}</span></td>
                                <td>
                                    @if($status === \App\Models\Inscricao::ATIVIDADE_CONFIRMADA)
                                        @if($presente)
                                            <span class="selo selo--verde">Presente</span>
                                        @else
                                            <span class="selo selo--cinza">Não registrada</span>
                                        @endif
                                    @else
                                        <span class="texto-suave">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="acoes mt">
            @if($inscricao->editavel())
                <a class="botao" href="{{ route('inscricoes.atividades.edit', $inscricao) }}">
                    {{ $atividades->isEmpty() ? 'Escolher atividades' : 'Alterar atividades' }}
                </a>

                <form action="{{ route('inscricoes.cancelar', $inscricao) }}" method="POST"
                      onsubmit="return confirm('Cancelar esta inscrição?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="botao botao--claro">Cancelar inscrição</button>
                </form>
            @endif

            <a class="botao botao--claro" href="{{ route('presencas.minhas') }}">Minhas presenças</a>
        </div>
    </div>
@endsection
