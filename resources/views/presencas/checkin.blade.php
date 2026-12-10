@extends('layouts.app')

@section('title', 'Check-in')

@section('content')
    <div class="cartao cartao--estreito">
        <p class="texto-suave">{{ $atividade->edicao?->nome }}</p>
        <h1>{{ $atividade->titulo }}</h1>

        <div class="grade grade--3 mt">
            <div>
                <div class="dado__rotulo">Quando</div>
                <div class="dado__valor">
                    {{ $atividade->inicio->format('d/m/Y') }},
                    {{ $atividade->inicio->format('H:i') }} às {{ $atividade->fim->format('H:i') }}
                </div>
            </div>
            <div>
                <div class="dado__rotulo">Local</div>
                <div class="dado__valor">{{ $atividade->local?->nome ?? '-' }}</div>
            </div>
            <div>
                <div class="dado__rotulo">Responsável</div>
                <div class="dado__valor">{{ $atividade->responsavel }}</div>
            </div>
        </div>

        @if($presenca?->presente)
            <div class="alerta alerta--sucesso mt">
                <strong>Presença confirmada!</strong>
                Registrada em {{ $presenca->registrada_em?->format('d/m/Y H:i') }}.
            </div>
        @elseif(! $vinculo)
            <div class="alerta alerta--erro mt">
                Não encontramos uma vaga <strong>confirmada</strong> sua nesta atividade.
                A presença só pode ser registrada após a confirmação do pagamento.
            </div>
        @elseif(! $atividade->checkinAberto())
            @php [$abre, $fecha] = $atividade->janelaCheckin(); @endphp
            <div class="alerta alerta--aviso mt">
                O check-in ainda não está disponível.
                A janela de confirmação vai de <strong>{{ $abre->format('d/m/Y H:i') }}</strong>
                a <strong>{{ $fecha->format('d/m/Y H:i') }}</strong>.
            </div>
        @else
            <div class="alerta alerta--aviso mt">
                Confirme sua presença somente se você estiver presente na atividade.
            </div>

            <form action="{{ route('presencas.checkin.store', ['token' => $atividade->qr_token]) }}" method="POST" class="mt">
                @csrf
                <button type="submit" class="botao">Confirmar minha presença</button>
            </form>
        @endif

        <p class="mt"><a href="{{ route('presencas.minhas') }}">Ver minhas presenças</a></p>
    </div>
@endsection
