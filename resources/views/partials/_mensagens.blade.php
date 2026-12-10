@foreach (['sucesso', 'success'] as $chave)
    @if (session($chave))
        <div class="alerta alerta--sucesso" role="status">{{ session($chave) }}</div>
    @endif
@endforeach

@foreach (['erro', 'error'] as $chave)
    @if (session($chave))
        <div class="alerta alerta--erro" role="alert">{{ session($chave) }}</div>
    @endif
@endforeach
