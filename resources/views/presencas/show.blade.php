@extends('layouts.app')

@section('content')
<section class="container">
<h2>Presenças: {{ $atividade->titulo }}</h2>
<p>{{ $atividade->data->format('d/m/Y') }} - {{ substr($atividade->horario, 0, 5) }} - {{ $atividade->turno_label }}</p>

<a href="{{ route('presencas.exportar', $atividade) }}">Exportar CSV</a>

@if(session('success'))
    <p>{{ session('success') }}</p>
@endif
@if(session('error'))
    <p>{{ session('error') }}</p>
@endif

<section aria-labelledby="scanner-title">
    <h3 id="scanner-title">Registrar presença pelo QR individual do aluno</h3>
    <p>Peça ao aluno para abrir o QR da atividade no celular. O código muda a cada 60 segundos.</p>

    <button id="iniciar-camera" type="button">Ler QR com a câmera</button>
    <button id="parar-camera" type="button" hidden>Parar câmera</button>
    <p id="status-camera" role="status" aria-live="polite">
        Se a câmera não estiver disponível, digite o código exibido abaixo do QR do aluno.
    </p>
    <video id="video-camera" playsinline muted hidden style="width: 100%; max-width: 480px;"></video>

    <form id="form-qr-aluno" method="POST" action="{{ route('presencas.qr.registrar-participante', $atividade) }}">
        @csrf
        <label for="token-qr">Código do QR</label>
        <input id="token-qr" name="token" type="text" maxlength="160" autocomplete="off" required>
        <button type="submit">Registrar presença</button>
    </form>
</section>

<h3>Presentes ({{ $presencas->count() }})</h3>
<ul>
@forelse($presencas as $presenca)
    <li>
        {{ $presenca->participante->name }}
        - {{ $presenca->tipo === 'manual' ? 'Manual' : 'QR Code' }}
        - {{ $presenca->registrada_em->format('d/m/Y H:i') }}
    </li>
@empty
    <li>Nenhum participante presente.</li>
@endforelse
</ul>

<h3>Ausentes ({{ $ausentes->count() }})</h3>
@foreach($ausentes as $ausente)
    <article>
        <strong>{{ $ausente->name }}</strong>
        <form method="POST" action="{{ route('presencas.manual', $atividade) }}">
            @csrf
            <input type="hidden" name="user_id" value="{{ $ausente->id }}">
            <input type="text" name="justificativa" minlength="5" required placeholder="Justificativa">
            <button type="submit">Registrar manualmente</button>
        </form>
    </article>
@endforeach
</section>
@endsection

@push('scripts')
<script>
    (function () {
        const iniciar = document.getElementById('iniciar-camera');
        const parar = document.getElementById('parar-camera');
        const video = document.getElementById('video-camera');
        const status = document.getElementById('status-camera');
        const campoToken = document.getElementById('token-qr');
        const formulario = document.getElementById('form-qr-aluno');
        let fluxoAtivo = false;
        let stream = null;

        function encerrarCamera() {
            fluxoAtivo = false;
            if (stream) {
                stream.getTracks().forEach((track) => track.stop());
                stream = null;
            }
            video.srcObject = null;
            video.hidden = true;
            iniciar.hidden = false;
            parar.hidden = true;
        }

        if (!('BarcodeDetector' in window) || !navigator.mediaDevices?.getUserMedia) {
            iniciar.disabled = true;
            status.textContent = 'Leitura por câmera indisponível neste navegador. Use o campo para digitar o código do aluno.';
            return;
        }

        iniciar.addEventListener('click', async function () {
            try {
                const detector = new BarcodeDetector({ formats: ['qr_code'] });
                stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: 'environment' } },
                    audio: false
                });
                video.srcObject = stream;
                video.hidden = false;
                await video.play();
                fluxoAtivo = true;
                iniciar.hidden = true;
                parar.hidden = false;
                status.textContent = 'Aponte a câmera para o QR do aluno.';

                async function procurarQr() {
                    if (!fluxoAtivo) return;
                    if (video.readyState < 2) {
                        requestAnimationFrame(procurarQr);
                        return;
                    }

                    try {
                        const codigos = await detector.detect(video);
                        if (codigos.length > 0) {
                            campoToken.value = codigos[0].rawValue;
                            status.textContent = 'QR lido. Registrando presença...';
                            encerrarCamera();
                            formulario.requestSubmit();
                            return;
                        }
                    } catch (erro) {
                        encerrarCamera();
                        status.textContent = 'Falha ao ler o QR: ' + erro.message;
                        return;
                    }

                    if (fluxoAtivo) requestAnimationFrame(procurarQr);
                }

                procurarQr();
            } catch (erro) {
                encerrarCamera();
                status.textContent = 'Não foi possível acessar a câmera: ' + erro.message;
            }
        });

        parar.addEventListener('click', function () {
            encerrarCamera();
            status.textContent = 'Leitura pela câmera interrompida.';
        });
    })();
</script>
@endpush
