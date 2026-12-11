@if(session('sucesso') || session('success'))
    <div class="alerta alerta--sucesso" role="status">{{ session('sucesso') ?? session('success') }}</div>
@endif

@if(session('erro') || session('error'))
    <div class="alerta alerta--erro" role="alert">{{ session('erro') ?? session('error') }}</div>
@endif