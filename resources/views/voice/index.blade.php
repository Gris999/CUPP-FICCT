@extends('layouts.dashboard')

@section('title', 'Consultas por Voz')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Búsqueda y análisis mediante comandos de voz')
@section('page_title', 'Consultas por voz')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Administracion'],
            ['label' => 'Consultas por voz', 'active' => true],
        ],
    ])
@endsection

@push('page_styles')
<style>
    .voice-card {
        border: 1px solid var(--border);
        border-radius: 24px;
        background: var(--bg-card);
        box-shadow: inset 0 0 0 1px rgba(255, 182, 93, 0.04);
        padding: 30px;
        margin-top: 24px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 24px;
    }

    .voice-card-header {
        text-align: center;
        max-width: 500px;
    }

    .voice-card-header h3 {
        margin: 0 0 8px;
        font-size: 1.8rem;
        color: var(--text-main);
    }

    .voice-card-header p {
        margin: 0;
        color: var(--text-soft);
        font-size: 1rem;
        line-height: 1.5;
    }

    /* ── Botón de Micrófono Centrado ───────────────────────────────────── */
    .mic-button-wrapper {
        position: relative;
        display: flex;
        justify-content: center;
        align-items: center;
        margin: 20px 0;
    }

    .voice-mic-btn {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        border: 3px solid rgba(255, 139, 31, 0.7);
        background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
        color: #ff8b1f;
        cursor: pointer;
        display: grid;
        place-items: center;
        box-shadow: 0 8px 32px rgba(255, 139, 31, 0.2);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        outline: none;
    }

    .voice-mic-btn:hover {
        transform: scale(1.06);
        box-shadow: 0 12px 40px rgba(255, 139, 31, 0.35);
    }

    .voice-mic-btn.is-listening {
        animation: voice-pulse-large 1.5s ease-in-out infinite;
        border-color: #58d66f;
        color: #58d66f;
    }

    .voice-mic-btn svg {
        width: 42px;
        height: 42px;
    }

    @keyframes voice-pulse-large {
        0%   { box-shadow: 0 0 0 0 rgba(88, 214, 111, 0.6); }
        70%  { box-shadow: 0 0 0 24px rgba(88, 214, 111, 0); }
        100% { box-shadow: 0 0 0 0 rgba(88, 214, 111, 0); }
    }

    /* ── Ondas de Sonido Animadas ──────────────────────────────────────── */
    .voice-waves {
        display: none;
        align-items: center;
        gap: 6px;
        height: 50px;
        margin: 10px 0;
    }

    .voice-waves.is-active {
        display: flex;
    }

    .voice-wave-bar {
        width: 5px;
        border-radius: 4px;
        background: linear-gradient(180deg, #ff8b1f, #ff630f);
        animation: voice-wave 0.8s ease-in-out infinite;
    }

    .voice-wave-bar:nth-child(1) { height: 16px; animation-delay: 0s; }
    .voice-wave-bar:nth-child(2) { height: 26px; animation-delay: 0.1s; }
    .voice-wave-bar:nth-child(3) { height: 38px; animation-delay: 0.2s; }
    .voice-wave-bar:nth-child(4) { height: 30px; animation-delay: 0.3s; }
    .voice-wave-bar:nth-child(5) { height: 20px; animation-delay: 0.4s; }
    .voice-wave-bar:nth-child(6) { height: 34px; animation-delay: 0.15s; }
    .voice-wave-bar:nth-child(7) { height: 18px; animation-delay: 0.35s; }

    @keyframes voice-wave {
        0%, 100% { transform: scaleY(0.4); }
        50%      { transform: scaleY(1); }
    }

    .listening-status-text {
        font-size: 1rem;
        color: #58d66f;
        font-weight: 700;
        letter-spacing: 0.05em;
        margin-top: -8px;
    }

    /* ── Contenedor de Textos y Respuestas ─────────────────────────────── */
    .voice-interactive-area {
        width: 100%;
        max-width: 800px;
        display: flex;
        flex-direction: column;
        gap: 18px;
    }

    .voice-box {
        border-radius: 18px;
        padding: 16px 20px;
        border: 1px solid rgba(255, 132, 29, 0.12);
        background: rgba(255, 255, 255, 0.02);
    }

    .voice-box-title {
        font-size: 0.8rem;
        color: var(--text-soft);
        text-transform: uppercase;
        letter-spacing: 0.08em;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .voice-transcript-text {
        color: var(--text-main);
        font-size: 1.1rem;
        line-height: 1.5;
        font-style: italic;
    }

    .voice-response-msg {
        font-size: 1.05rem;
        line-height: 1.6;
    }

    .voice-response-msg.is-success { color: #d8ffe0; }
    .voice-response-msg.is-error { color: #ffd5d5; }
    .voice-response-msg.is-info { color: #d0e8ff; }

    /* ── Input Manual / Barra de Búsqueda ──────────────────────────────── */
    .voice-input-row {
        display: flex;
        gap: 12px;
        width: 100%;
        max-width: 800px;
    }

    .voice-text-input {
        flex: 1;
        min-height: 54px;
        padding: 0 20px;
        border-radius: 16px;
        border: 1px solid rgba(255, 132, 29, 0.22);
        background: rgba(15, 16, 20, 0.6);
        color: var(--text-main);
        font-size: 1rem;
        outline: none;
        transition: border-color 0.2s;
    }

    .voice-text-input:focus {
        border-color: rgba(255, 139, 31, 0.5);
    }

    .voice-send-btn {
        width: 54px;
        height: 54px;
        border-radius: 16px;
        border: 1px solid rgba(255, 139, 31, 0.28);
        background: rgba(255, 139, 31, 0.12);
        color: #ff8b1f;
        cursor: pointer;
        display: grid;
        place-items: center;
        transition: all 0.2s;
    }

    .voice-send-btn:hover {
        background: rgba(255, 139, 31, 0.22);
        border-color: rgba(255, 139, 31, 0.5);
    }

    .voice-send-btn svg {
        width: 22px;
        height: 22px;
    }

    /* ── Sugerencias / Fichas ──────────────────────────────────────────── */
    .voice-suggestions-wrap {
        width: 100%;
        max-width: 800px;
    }

    .suggestions-list {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 8px;
    }

    .suggestion-chip {
        padding: 6px 12px;
        border-radius: 10px;
        border: 1px solid rgba(255, 132, 29, 0.14);
        background: rgba(255, 255, 255, 0.03);
        color: var(--text-soft);
        font-size: 0.8rem;
        cursor: pointer;
        transition: all 0.2s;
    }

    .suggestion-chip:hover {
        background: rgba(255, 139, 31, 0.1);
        border-color: rgba(255, 139, 31, 0.3);
        color: #ff8b1f;
    }

    /* ── Tabla de Resultados de Búsqueda ──────────────────────────────── */
    .voice-results-wrap {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
        border-radius: 18px;
        border: 1px solid rgba(255, 132, 29, 0.15);
        margin-top: 10px;
    }

    .voice-results-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.88rem;
        text-align: left;
    }

    .voice-results-table th {
        padding: 14px 16px;
        background: rgba(255, 139, 31, 0.08);
        color: #ffbf34;
        font-weight: 700;
        border-bottom: 1px solid rgba(255, 132, 29, 0.18);
    }

    .voice-results-table td {
        padding: 12px 16px;
        color: var(--text-soft);
        border-bottom: 1px solid rgba(255, 255, 255, 0.04);
        white-space: nowrap;
    }

    .voice-results-table tr:hover td {
        background: rgba(255, 139, 31, 0.04);
        color: var(--text-main);
    }

    .results-count {
        margin-top: 8px;
        font-size: 0.82rem;
        color: var(--text-soft);
        text-align: right;
    }

    /* ── Unsupported alert ────────────────────────────────────────────── */
    .voice-unsupported-alert {
        display: none;
        width: 100%;
        max-width: 800px;
        padding: 16px;
        border-radius: 16px;
        border: 1px solid rgba(255, 191, 52, 0.22);
        background: rgba(255, 191, 52, 0.06);
        color: #ffe0b6;
        font-size: 0.9rem;
        line-height: 1.5;
        text-align: center;
    }

    /* ── Spinner de carga ────────────────────────────────────────────── */
    .voice-loading-spinner {
        display: none;
        justify-content: center;
        padding: 20px 0;
    }

    .spinner {
        width: 40px;
        height: 40px;
        border: 4px solid rgba(255, 139, 31, 0.15);
        border-top-color: #ff8b1f;
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }

    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    /* ── Responsividad ────────────────────────────────────────────────── */
    @media (max-width: 768px) {
        .voice-card {
            padding: 20px 16px;
        }
        .voice-mic-btn {
            width: 80px;
            height: 80px;
        }
        .voice-mic-btn svg {
            width: 32px;
            height: 32px;
        }
    }
</style>
@endpush

@section('content')
    <div class="voice-card">
        <div class="voice-card-header">
            <h3>Asistente de Consultas por Voz</h3>
            <p>Haz clic en el micrófono naranja y habla para consultar información del sistema (o escribe tus comandos directamente abajo).</p>
        </div>

        {{-- Micrófono y Ondas --}}
        <div class="mic-button-wrapper">
            <button class="voice-mic-btn" id="voiceMicBtn" type="button" aria-label="Comenzar a hablar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/>
                    <path d="M19 10v2a7 7 0 0 1-14 0v-2"/>
                    <line x1="12" y1="19" x2="12" y2="22"/>
                </svg>
            </button>
        </div>

        <div class="voice-waves" id="voiceWaves">
            <div class="voice-wave-bar"></div>
            <div class="voice-wave-bar"></div>
            <div class="voice-wave-bar"></div>
            <div class="voice-wave-bar"></div>
            <div class="voice-wave-bar"></div>
            <div class="voice-wave-bar"></div>
            <div class="voice-wave-bar"></div>
        </div>
        <div class="listening-status-text" id="listeningStatusText" style="display: none;">Escuchando tu voz...</div>

        {{-- Browser Unsupported Alert --}}
        <div class="voice-unsupported-alert" id="voiceUnsupportedAlert">
            ⚠️ Reconocimiento de voz no disponible.<br>
            Asegúrate de usar Google Chrome y acceder desde un sitio seguro (como localhost o HTTPS) para poder hablar.<br>
            Puedes escribir y enviar tus comandos de texto en la barra de abajo.
        </div>

        {{-- Barra de entrada manual --}}
        <div class="voice-input-row">
            <input type="text" class="voice-text-input" id="voiceTextInput" placeholder="Ej. Mostrar postulantes aprobados, pagos pendientes..." autocomplete="off">
            <button class="voice-send-btn" id="voiceSendBtn" type="button" aria-label="Enviar comando">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
                </svg>
            </button>
        </div>

        {{-- Sugerencias rápidas --}}
        <div class="voice-suggestions-wrap">
            <div class="voice-box-title">Comandos sugeridos para probar</div>
            <div class="suggestions-list">
                <span class="suggestion-chip" data-cmd="Mostrar postulantes">Mostrar postulantes</span>
                <span class="suggestion-chip" data-cmd="Mostrar postulantes aprobados">Postulantes aprobados</span>
                <span class="suggestion-chip" data-cmd="Mostrar pagos pendientes">Pagos pendientes</span>
                <span class="suggestion-chip" data-cmd="Mostrar pagos confirmados">Pagos validados</span>
                <span class="suggestion-chip" data-cmd="Generar reporte de postulantes">Reporte postulantes</span>
                <span class="suggestion-chip" data-cmd="Generar reporte de pagos">Reporte pagos</span>
                <span class="suggestion-chip" data-cmd="Ayuda">Ayuda de comandos</span>
            </div>
        </div>

        {{-- Zona Interactiva de Resultados --}}
        <div class="voice-interactive-area">
            {{-- Spinner de carga --}}
            <div class="voice-loading-spinner" id="voiceSpinner">
                <div class="spinner"></div>
            </div>

            {{-- Transcripción --}}
            <div class="voice-box" id="voiceTranscriptBox" style="display: none;">
                <div class="voice-box-title">Texto interpretado</div>
                <div class="voice-transcript-text" id="voiceTranscriptText">...</div>
            </div>

            {{-- Mensaje de respuesta --}}
            <div class="voice-box" id="voiceResponseBox" style="display: none;">
                <div class="voice-box-title">Respuesta del asistente</div>
                <div class="voice-response-msg" id="voiceResponseMsg"></div>
            </div>

            {{-- Tabla de Resultados --}}
            <div id="voiceResultsArea" style="display: none;">
                <div class="voice-box-title">Datos devueltos</div>
                <div class="voice-results-wrap">
                    <table class="voice-results-table">
                        <thead id="voiceResultsHead"></thead>
                        <tbody id="voiceResultsBody"></tbody>
                    </table>
                </div>
                <div class="results-count" id="voiceResultsCount"></div>
            </div>
        </div>
    </div>
@endsection

@push('page_scripts')
<script>
(function () {
    'use strict';

    // ── Elementos DOM ────────────────────────────────────────────────
    const micBtn          = document.getElementById('voiceMicBtn');
    const waves           = document.getElementById('voiceWaves');
    const statusText      = document.getElementById('listeningStatusText');
    const unsupportedEl   = document.getElementById('voiceUnsupportedAlert');
    const textInput       = document.getElementById('voiceTextInput');
    const sendBtn         = document.getElementById('voiceSendBtn');
    const spinner         = document.getElementById('voiceSpinner');
    const transcriptBox   = document.getElementById('voiceTranscriptBox');
    const transcriptText  = document.getElementById('voiceTranscriptText');
    const responseBox     = document.getElementById('voiceResponseBox');
    const responseMsg     = document.getElementById('voiceResponseMsg');
    const resultsArea     = document.getElementById('voiceResultsArea');
    const resultsHead     = document.getElementById('voiceResultsHead');
    const resultsBody     = document.getElementById('voiceResultsBody');
    const resultsCount    = document.getElementById('voiceResultsCount');

    // ── Estado ───────────────────────────────────────────────────────
    let isListening = false;
    let recognition = null;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const voiceQueryUrl = '{{ route("voice.query") }}';

    // ── Verificar soporte de Web Speech API ──────────────────────────
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    const speechSupported = !!SpeechRecognition;

    if (speechSupported) {
        recognition = new SpeechRecognition();
        recognition.lang = 'es-ES';
        recognition.continuous = false;
        recognition.interimResults = true;
        recognition.maxAlternatives = 1;

        recognition.onstart = function () {
            isListening = true;
            micBtn.classList.add('is-listening');
            waves.classList.add('is-active');
            statusText.style.display = 'block';
            hideResponse();
            hideResults();
        };

        recognition.onresult = function (event) {
            let finalTranscript = '';
            let interimTranscript = '';

            for (let i = event.resultIndex; i < event.results.length; i++) {
                const transcript = event.results[i][0].transcript;
                if (event.results[i].isFinal) {
                    finalTranscript += transcript;
                } else {
                    interimTranscript += transcript;
                }
            }

            if (finalTranscript) {
                showTranscript(finalTranscript);
                processCommand(finalTranscript);
            } else if (interimTranscript) {
                showTranscript(interimTranscript + '...');
            }
        };

        recognition.onerror = function (event) {
            resetListeningState();
            if (event.error === 'no-speech') {
                showResponse('No se escuchó nada. Intenta de nuevo.', 'info');
            } else if (event.error === 'not-allowed') {
                showResponse('Micrófono denegado. Habilita los permisos en tu navegador.', 'error');
            } else {
                showResponse('Error de reconocimiento: ' + event.error, 'error');
            }
        };

        recognition.onend = function () {
            resetListeningState();
        };
    } else {
        unsupportedEl.style.display = 'block';
    }

    // ── Control del Botón del Micrófono ──────────────────────────────
    micBtn.addEventListener('click', function () {
        if (!speechSupported) {
            showResponse('El reconocimiento de voz no está soportado en este navegador. Escribe tu comando abajo.', 'info');
            return;
        }

        if (isListening) {
            stopListening();
        } else {
            startListening();
        }
    });

    function startListening() {
        if (isListening) return;
        try {
            recognition.start();
        } catch (e) {
            console.error(e);
        }
    }

    function stopListening() {
        if (!isListening) return;
        try {
            recognition.stop();
        } catch (e) {
            console.error(e);
        }
    }

    function resetListeningState() {
        isListening = false;
        micBtn.classList.remove('is-listening');
        waves.classList.remove('is-active');
        statusText.style.display = 'none';
    }

    // ── Input de texto manual ────────────────────────────────────────
    sendBtn.addEventListener('click', function () {
        submitTextInput();
    });

    textInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            submitTextInput();
        }
    });

    function submitTextInput() {
        const text = textInput.value.trim();
        if (!text) return;
        showTranscript(text);
        processCommand(text);
        textInput.value = '';
    }

    // ── Chips de sugerencias ─────────────────────────────────────────
    document.querySelectorAll('.suggestion-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            const cmd = chip.getAttribute('data-cmd');
            textInput.value = cmd;
            showTranscript(cmd);
            processCommand(cmd);
        });
    });

    // ── Procesamiento AJAX ────────────────────────────────────────────
    function processCommand(text) {
        showLoading(true);
        hideResponse();
        hideResults();

        fetch(voiceQueryUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ text: text }),
        })
        .then(function (res) {
            if (!res.ok) throw new Error('Servidor devolvió error');
            return res.json();
        })
        .then(function (data) {
            showLoading(false);

            // Mostrar mensaje
            const type = data.success ? 'success' : 'error';
            showResponse(data.message || 'Consulta realizada.', type);

            // Renderizar resultados
            if (data.data && data.data.length > 0 && data.columns && data.columns.length > 0) {
                renderResults(data.columns, data.data);
            }

            // Síntesis de voz
            speakResponse(data.message);
        })
        .catch(function (err) {
            showLoading(false);
            showResponse('Error al procesar la solicitud. Intenta de nuevo.', 'error');
            console.error('Fetch error:', err);
        });
    }

    // ── UI Helpers ───────────────────────────────────────────────────
    function showTranscript(text) {
        transcriptText.textContent = text;
        transcriptBox.style.display = 'block';
    }

    function showResponse(message, type) {
        responseMsg.textContent = message;
        responseMsg.className = 'voice-response-msg is-' + type;
        responseBox.style.display = 'block';
    }

    function hideResponse() {
        responseBox.style.display = 'none';
    }

    function showLoading(show) {
        spinner.style.display = show ? 'flex' : 'none';
    }

    function hideResults() {
        resultsArea.style.display = 'none';
    }

    function renderResults(columns, data) {
        // Render headers
        let headHtml = '<tr>';
        columns.forEach(function (col) {
            headHtml += '<th>' + escapeHtml(col) + '</th>';
        });
        headHtml += '</tr>';
        resultsHead.innerHTML = headHtml;

        // Render rows
        let bodyHtml = '';
        data.forEach(function (row) {
            bodyHtml += '<tr>';
            columns.forEach(function (col) {
                bodyHtml += '<td title="' + escapeHtml(String(row[col] ?? '—')) + '">' + escapeHtml(String(row[col] ?? '—')) + '</td>';
            });
            bodyHtml += '</tr>';
        });
        resultsBody.innerHTML = bodyHtml;

        // Render count
        resultsCount.textContent = 'Registros devueltos: ' + data.length;
        resultsArea.style.display = 'block';
    }

    // ── Síntesis de voz ──────────────────────────────────────────────
    function speakResponse(text) {
        if (!window.speechSynthesis) return;
        
        // Detener lectura anterior
        window.speechSynthesis.cancel();

        const cleanText = text.replace(/[¿?¡!]/g, '');
        const utterance = new SpeechSynthesisUtterance(cleanText);
        utterance.lang = 'es-ES';
        utterance.rate = 1.0;
        utterance.pitch = 1.0;

        window.speechSynthesis.speak(utterance);
    }

    // Escapar HTML para seguridad
    function escapeHtml(str) {
        return str
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
})();
</script>
@endpush
