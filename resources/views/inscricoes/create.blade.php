@extends('layouts.app')

@section('title', 'Fazer inscrição')

@section('content')
    <div class="cartao cartao--form">
        <h1>Confirmar inscrição</h1>
        <p class="texto-suave">{{ $edicao->nome }}</p>

        <div class="grade grade--3 mt">
            <div>
                <div class="dado__rotulo">Período do evento</div>
                <div class="dado__valor">
                    {{ $edicao->data_inicio->format('d/m/Y') }} a {{ $edicao->data_fim->format('d/m/Y') }}
                </div>
            </div>
            <div>
                <div class="dado__rotulo">Taxa de inscrição</div>
                <div class="dado__valor">R$ {{ number_format((float) $edicao->valor_inscricao, 2, ',', '.') }}</div>
            </div>
            <div>
                <div class="dado__rotulo">Seu período de inscrição</div>
                <div class="dado__valor">{{ $edicao->descricaoPeriodo(auth()->user()->tipo_participante) }}</div>
            </div>
        </div>

        @if($motivo)
            <div class="alerta alerta--aviso mt">{{ $motivo }}</div>
        @else
            <div class="alerta alerta--aviso mt">
                A inscrição fica <strong>pendente</strong> até a confirmação do pagamento via Pix.
                Você poderá escolher as atividades logo após criar a inscrição.
            </div>

            <form action="{{ route('inscricoes.store') }}" method="POST" class="mt">
                @csrf
                <div class="acoes">
                    <button type="submit" class="botao">Confirmar inscrição</button>
                    <a class="botao botao--claro" href="{{ route('home') }}">Cancelar</a>
                </div>
            </form>
        @endif
    </div>
@endsection
