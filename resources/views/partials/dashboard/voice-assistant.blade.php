{{-- ══════════════════════════════════════════════════════════════════════════
     ASISTENTE DE VOZ — CUP FICCT
     Componente flotante con Web Speech API + SpeechSynthesis
     ══════════════════════════════════════════════════════════════════════════ --}}

@push('page_styles')
<style>
    /* ── Botón Flotante ───────────────────────────────────────────────── */
    .voice-fab {
        position: fixed;
        bottom: 28px;
        right: 28px;
        z-index: 9999;
        width: 62px;
        height: 62px;
        border-radius: 50%;
        border: 2px solid rgba(255, 139, 31, 0.7);
        background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
        color: #ff8b1f;
        cursor: pointer;
        display: grid;
        place-items: center;
        box-shadow:
            0 4px 24px rgba(255, 139, 31, 0.28),
            0 0 0 0 rgba(255, 139, 31, 0.4);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .voice-fab:hover {
        transform: scale(1.08);
        box-shadow:
            0 6px 32px rgba(255, 139, 31, 0.38),
            0 0 0 4px rgba(255, 139, 31, 0.12);
    }
    .voice-fab.is-listening {
        animation: voice-pulse 1.5s ease-in-out infinite;
        border-color: #58d66f;
        color: #58d66f;
        box-shadow: 0 0 0 0 rgba(88, 214, 111, 0.5);
    }
    .voice-fab svg {
        width: 26px;
        height: 26px;
    }
    @keyframes voice-pulse {
        0%   { box-shadow: 0 0 0 0 rgba(88, 214, 111, 0.5); }
        70%  { box-shadow: 0 0 0 16px rgba(88, 214, 111, 0); }
        100% { box-shadow: 0 0 0 0 rgba(88, 214, 111, 0); }
    }

    /* ── Panel Principal ──────────────────────────────────────────────── */
    .voice-panel {
        position: fixed;
        bottom: 100px;
        right: 28px;
        z-index: 9998;
        width: min(460px, calc(100vw - 40px));
        max-height: calc(100vh - 140px);
        border: 1px solid rgba(255, 132, 29, 0.22);
        border-radius: 22px;
        background: rgba(10, 14, 22, 0.96);
        backdrop-filter: blur(20px);
        box-shadow:
            0 20px 60px rgba(0, 0, 0, 0.5),
            0 0 40px rgba(255, 139, 31, 0.08);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        opacity: 0;
        transform: translateY(20px) scale(0.95);
        pointer-events: none;
        transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .voice-panel.is-visible {
        opacity: 1;
        transform: translateY(0) scale(1);
        pointer-events: auto;
    }

    /* ── Header del Panel ─────────────────────────────────────────────── */
    .voice-header {
        padding: 18px 20px 14px;
        border-bottom: 1px solid rgba(255, 132, 29, 0.14);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .voice-header-left {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .voice-header-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: rgba(255, 139, 31, 0.12);
        border: 1px solid rgba(255, 139, 31, 0.28);
        display: grid;
        place-items: center;
        color: #ff8b1f;
    }
    .voice-header-icon svg {
        width: 18px;
        height: 18px;
    }
    .voice-header-title {
        font-size: 1rem;
        font-weight: 700;
        color: #f7efe6;
    }
    .voice-header-subtitle {
        font-size: 0.78rem;
        color: #9a8e84;
    }
    .voice-close {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: 1px solid rgba(255, 132, 29, 0.14);
        background: rgba(255, 255, 255, 0.04);
        color: #9a8e84;
        cursor: pointer;
        display: grid;
        place-items: center;
        transition: all 0.2s;
    }
    .voice-close:hover {
        background: rgba(255, 115, 115, 0.12);
        color: #ff7d7d;
        border-color: rgba(255, 115, 115, 0.3);
    }

    /* ── Body del Panel ───────────────────────────────────────────────── */
    .voice-body {
        padding: 16px 20px;
        overflow-y: auto;
        flex: 1;
        min-height: 0;
        max-height: 400px;
    }

    /* ── Indicador de Escucha ─────────────────────────────────────────── */
    .voice-listening {
        display: none;
        flex-direction: column;
        align-items: center;
        gap: 12px;
        padding: 16px 0;
    }
    .voice-listening.is-active {
        display: flex;
    }
    .voice-waves {
        display: flex;
        align-items: center;
        gap: 4px;
        height: 40px;
    }
    .voice-wave-bar {
        width: 4px;
        border-radius: 4px;
        background: linear-gradient(180deg, #ff8b1f, #ff630f);
        animation: voice-wave 0.8s ease-in-out infinite;
    }
    .voice-wave-bar:nth-child(1) { height: 12px; animation-delay: 0s; }
    .voice-wave-bar:nth-child(2) { height: 20px; animation-delay: 0.1s; }
    .voice-wave-bar:nth-child(3) { height: 30px; animation-delay: 0.2s; }
    .voice-wave-bar:nth-child(4) { height: 24px; animation-delay: 0.3s; }
    .voice-wave-bar:nth-child(5) { height: 16px; animation-delay: 0.4s; }
    .voice-wave-bar:nth-child(6) { height: 28px; animation-delay: 0.15s; }
    .voice-wave-bar:nth-child(7) { height: 14px; animation-delay: 0.35s; }
    @keyframes voice-wave {
        0%, 100% { transform: scaleY(0.4); }
        50%      { transform: scaleY(1); }
    }
    .voice-listening-text {
        font-size: 0.88rem;
        color: #58d66f;
        font-weight: 600;
    }

    /* ── Texto Reconocido ─────────────────────────────────────────────── */
    .voice-transcript {
        display: none;
        margin-bottom: 14px;
    }
    .voice-transcript.has-text {
        display: block;
    }
    .voice-transcript-label {
        font-size: 0.72rem;
        color: #9a8e84;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        font-weight: 700;
        margin-bottom: 6px;
    }
    .voice-transcript-text {
        padding: 10px 14px;
        border-radius: 12px;
        border: 1px solid rgba(255, 139, 31, 0.18);
        background: rgba(255, 139, 31, 0.06);
        color: #f7efe6;
        font-size: 0.92rem;
        line-height: 1.5;
        word-break: break-word;
    }

    /* ── Mensaje de Respuesta ─────────────────────────────────────────── */
    .voice-response {
        display: none;
        margin-bottom: 14px;
    }
    .voice-response.has-content {
        display: block;
    }
    .voice-response-message {
        padding: 10px 14px;
        border-radius: 12px;
        font-size: 0.9rem;
        line-height: 1.5;
    }
    .voice-response-message.is-success {
        border: 1px solid rgba(88, 214, 111, 0.22);
        background: rgba(88, 214, 111, 0.08);
        color: #d8ffe0;
    }
    .voice-response-message.is-error {
        border: 1px solid rgba(255, 115, 115, 0.22);
        background: rgba(184, 42, 42, 0.08);
        color: #ffd5d5;
    }
    .voice-response-message.is-info {
        border: 1px solid rgba(100, 180, 255, 0.22);
        background: rgba(40, 100, 200, 0.08);
        color: #d0e8ff;
    }

    /* ── Tabla de Resultados ───────────────────────────────────────────── */
    .voice-results {
        display: none;
    }
    .voice-results.has-data {
        display: block;
    }
    .voice-results-label {
        font-size: 0.72rem;
        color: #9a8e84;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        font-weight: 700;
        margin-bottom: 8px;
    }
    .voice-results-table-wrap {
        overflow-x: auto;
        border-radius: 12px;
        border: 1px solid rgba(255, 132, 29, 0.14);
    }
    .voice-results-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.82rem;
    }
    .voice-results-table th {
        padding: 10px 12px;
        background: rgba(255, 139, 31, 0.1);
        color: #ffbf34;
        font-weight: 700;
        text-align: left;
        white-space: nowrap;
        border-bottom: 1px solid rgba(255, 132, 29, 0.18);
    }
    .voice-results-table td {
        padding: 8px 12px;
        color: #d8cdc3;
        border-bottom: 1px solid rgba(255, 255, 255, 0.04);
        max-width: 180px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .voice-results-table tbody tr:hover td {
        background: rgba(255, 139, 31, 0.05);
        color: #f7efe6;
    }
    .voice-results-table tbody tr:last-child td {
        border-bottom: none;
    }
    .voice-results-count {
        margin-top: 8px;
        font-size: 0.78rem;
        color: #9a8e84;
        text-align: right;
    }

    /* ── Footer / Input Manual ────────────────────────────────────────── */
    .voice-footer {
        padding: 12px 20px 16px;
        border-top: 1px solid rgba(255, 132, 29, 0.14);
    }
    .voice-input-row {
        display: flex;
        gap: 8px;
    }
    .voice-text-input {
        flex: 1;
        padding: 10px 14px;
        border-radius: 12px;
        border: 1px solid rgba(255, 132, 29, 0.18);
        background: rgba(255, 255, 255, 0.04);
        color: #f7efe6;
        font-size: 0.88rem;
        outline: none;
        transition: border-color 0.2s;
    }
    .voice-text-input::placeholder {
        color: #6b5f55;
    }
    .voice-text-input:focus {
        border-color: rgba(255, 139, 31, 0.5);
    }
    .voice-send-btn {
        width: 42px;
        height: 42px;
        border-radius: 12px;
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
        width: 18px;
        height: 18px;
    }

    /* ── Comandos Sugeridos ────────────────────────────────────────────── */
    .voice-suggestions {
        margin-top: 12px;
    }
    .voice-suggestions-toggle {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.78rem;
        color: #9a8e84;
        cursor: pointer;
        background: none;
        border: none;
        padding: 0;
        transition: color 0.2s;
    }
    .voice-suggestions-toggle:hover {
        color: #ff8b1f;
    }
    .voice-suggestions-toggle svg {
        width: 14px;
        height: 14px;
        transition: transform 0.2s;
    }
    .voice-suggestions-toggle.is-open svg {
        transform: rotate(90deg);
    }
    .voice-suggestions-list {
        display: none;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 8px;
    }
    .voice-suggestions-list.is-visible {
        display: flex;
    }
    .voice-suggestion-chip {
        padding: 5px 10px;
        border-radius: 8px;
        border: 1px solid rgba(255, 132, 29, 0.14);
        background: rgba(255, 255, 255, 0.03);
        color: #d8cdc3;
        font-size: 0.74rem;
        cursor: pointer;
        transition: all 0.2s;
        white-space: nowrap;
    }
    .voice-suggestion-chip:hover {
        background: rgba(255, 139, 31, 0.1);
        border-color: rgba(255, 139, 31, 0.3);
        color: #ff8b1f;
    }

    /* ── Loading Spinner ──────────────────────────────────────────────── */
    .voice-loading {
        display: none;
        justify-content: center;
        padding: 20px 0;
    }
    .voice-loading.is-active {
        display: flex;
    }
    .voice-spinner {
        width: 32px;
        height: 32px;
        border: 3px solid rgba(255, 139, 31, 0.2);
        border-top-color: #ff8b1f;
        border-radius: 50%;
        animation: voice-spin 0.7s linear infinite;
    }
    @keyframes voice-spin {
        to { transform: rotate(360deg); }
    }

    /* ── Browser Support Warning ──────────────────────────────────────── */
    .voice-unsupported {
        display: none;
        padding: 14px;
        border-radius: 12px;
        border: 1px solid rgba(255, 191, 52, 0.22);
        background: rgba(255, 191, 52, 0.08);
        color: #ffe0b6;
        font-size: 0.85rem;
        line-height: 1.5;
        text-align: center;
    }

    /* ── Responsividad Móvil ───────────────────────────────────────────── */
    @media (max-width: 600px) {
        .voice-fab {
            bottom: 16px !important;
            right: 16px !important;
            width: 50px !important;
            height: 50px !important;
        }
        .voice-fab svg {
            width: 22px !important;
            height: 22px !important;
            max-width: 22px !important;
            max-height: 22px !important;
        }
        .voice-panel {
            bottom: 80px !important;
            right: 16px !important;
            width: calc(100vw - 32px) !important;
            max-height: calc(100vh - 110px) !important;
        }
        .voice-body {
            max-height: calc(100vh - 260px) !important;
        }
    }
</style>
@endpush

{{-- ── Botón Flotante con estilos inline para evitar saltos gigantescos ── --}}
<button class="voice-fab" id="voiceFab" type="button" aria-label="Asistente de voz" title="Asistente de Voz" style="position: fixed; bottom: 28px; right: 28px; z-index: 9999; width: 62px; height: 62px; border-radius: 50%; border: 2px solid rgba(255, 139, 31, 0.7); background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%); color: #ff8b1f; cursor: pointer; display: grid; place-items: center; box-shadow: 0 4px 24px rgba(255, 139, 31, 0.28);">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 26px; height: 26px; display: block; max-width: 26px; max-height: 26px;">
        <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/>
        <path d="M19 10v2a7 7 0 0 1-14 0v-2"/>
        <line x1="12" y1="19" x2="12" y2="22"/>
    </svg>
</button>

{{-- ── Panel del Asistente ────────────────────────────────────────────── --}}
<div class="voice-panel" id="voicePanel">
    <div class="voice-header">
        <div class="voice-header-left">
            <div class="voice-header-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/>
                    <path d="M19 10v2a7 7 0 0 1-14 0v-2"/>
                </svg>
            </div>
            <div>
                <div class="voice-header-title">Asistente de Voz</div>
                <div class="voice-header-subtitle">CUP FICCT — Consultas por Voz</div>
            </div>
        </div>
        <button class="voice-close" id="voiceClose" type="button" aria-label="Cerrar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
            </svg>
        </button>
    </div>

    <div class="voice-body" id="voiceBody">
        {{-- Indicador de escucha --}}
        <div class="voice-listening" id="voiceListening">
            <div class="voice-waves">
                <div class="voice-wave-bar"></div>
                <div class="voice-wave-bar"></div>
                <div class="voice-wave-bar"></div>
                <div class="voice-wave-bar"></div>
                <div class="voice-wave-bar"></div>
                <div class="voice-wave-bar"></div>
                <div class="voice-wave-bar"></div>
            </div>
            <div class="voice-listening-text">Escuchando...</div>
        </div>

        {{-- Loading --}}
        <div class="voice-loading" id="voiceLoading">
            <div class="voice-spinner"></div>
        </div>

        {{-- Texto reconocido --}}
        <div class="voice-transcript" id="voiceTranscript">
            <div class="voice-transcript-label">Texto reconocido</div>
            <div class="voice-transcript-text" id="voiceTranscriptText"></div>
        </div>

        {{-- Respuesta --}}
        <div class="voice-response" id="voiceResponse">
            <div class="voice-response-message" id="voiceResponseMessage"></div>
        </div>

        {{-- Tabla de resultados --}}
        <div class="voice-results" id="voiceResults">
            <div class="voice-results-label">Resultados</div>
            <div class="voice-results-table-wrap">
                <table class="voice-results-table" id="voiceResultsTable">
                    <thead id="voiceResultsHead"></thead>
                    <tbody id="voiceResultsBody"></tbody>
                </table>
            </div>
            <div class="voice-results-count" id="voiceResultsCount"></div>
        </div>

        {{-- Aviso de navegador no soportado --}}
        <div class="voice-unsupported" id="voiceUnsupported">
            ⚠️ Reconocimiento de voz no disponible.<br>
            Asegúrate de usar Google Chrome y acceder desde un sitio seguro (como localhost o HTTPS).<br>
            Puedes escribir y enviar comandos de texto aquí abajo.
        </div>
    </div>

    <div class="voice-footer">
        <div class="voice-input-row">
            <input type="text" class="voice-text-input" id="voiceTextInput" placeholder="Escribe un comando..." autocomplete="off">
            <button class="voice-send-btn" id="voiceSendBtn" type="button" aria-label="Enviar comando">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
                </svg>
            </button>
        </div>
        <div class="voice-suggestions">
            <button class="voice-suggestions-toggle" id="voiceSuggestionsToggle" type="button">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 6 6 6-6 6"/></svg>
                Comandos sugeridos
            </button>
            <div class="voice-suggestions-list" id="voiceSuggestionsList">
                <span class="voice-suggestion-chip" data-cmd="Mostrar postulantes">Mostrar postulantes</span>
                <span class="voice-suggestion-chip" data-cmd="Mostrar postulantes aprobados">Postulantes aprobados</span>
                <span class="voice-suggestion-chip" data-cmd="Mostrar pagos pendientes">Pagos pendientes</span>
                <span class="voice-suggestion-chip" data-cmd="Mostrar pagos confirmados">Pagos confirmados</span>
                <span class="voice-suggestion-chip" data-cmd="Generar reporte de postulantes">Reporte postulantes</span>
                <span class="voice-suggestion-chip" data-cmd="Generar reporte de pagos">Reporte pagos</span>
                <span class="voice-suggestion-chip" data-cmd="Ayuda">Ayuda</span>
            </div>
        </div>
    </div>
</div>

@push('page_scripts')
<script>
(function () {
    'use strict';

    // ── Elementos DOM ────────────────────────────────────────────────
    const fab            = document.getElementById('voiceFab');
    const panel          = document.getElementById('voicePanel');
    const closeBtn       = document.getElementById('voiceClose');
    const listeningEl    = document.getElementById('voiceListening');
    const loadingEl      = document.getElementById('voiceLoading');
    const transcriptEl   = document.getElementById('voiceTranscript');
    const transcriptText = document.getElementById('voiceTranscriptText');
    const responseEl     = document.getElementById('voiceResponse');
    const responseMsg    = document.getElementById('voiceResponseMessage');
    const resultsEl      = document.getElementById('voiceResults');
    const resultsHead    = document.getElementById('voiceResultsHead');
    const resultsBody    = document.getElementById('voiceResultsBody');
    const resultsCount   = document.getElementById('voiceResultsCount');
    const textInput      = document.getElementById('voiceTextInput');
    const sendBtn        = document.getElementById('voiceSendBtn');
    const sugToggle      = document.getElementById('voiceSuggestionsToggle');
    const sugList        = document.getElementById('voiceSuggestionsList');
    const unsupportedEl  = document.getElementById('voiceUnsupported');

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
            fab.classList.add('is-listening');
            listeningEl.classList.add('is-active');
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
            isListening = false;
            fab.classList.remove('is-listening');
            listeningEl.classList.remove('is-active');

            if (event.error === 'no-speech') {
                showResponse('No se detectó voz. Intenta de nuevo.', 'info');
            } else if (event.error === 'not-allowed') {
                showResponse('Permiso de micrófono denegado. Habilítalo en la configuración del navegador.', 'error');
            } else {
                showResponse('Error de reconocimiento: ' + event.error, 'error');
            }
        };

        recognition.onend = function () {
            isListening = false;
            fab.classList.remove('is-listening');
            listeningEl.classList.remove('is-active');
        };
    }

    // ── Toggle Panel ─────────────────────────────────────────────────
    fab.addEventListener('click', function () {
        if (panel.classList.contains('is-visible')) {
            // Si el panel ya está abierto, iniciar/detener escucha
            if (isListening) {
                stopListening();
            } else {
                startListening();
            }
        } else {
            openPanel();
        }
    });

    closeBtn.addEventListener('click', function () {
        closePanel();
    });

    function openPanel() {
        panel.classList.add('is-visible');
        if (!speechSupported) {
            unsupportedEl.style.display = 'block';
        }
        textInput.focus();
    }

    function closePanel() {
        panel.classList.remove('is-visible');
        stopListening();
    }

    // ── Escucha ──────────────────────────────────────────────────────
    function startListening() {
        if (!speechSupported || isListening) return;
        try {
            recognition.start();
        } catch (e) {
            // Puede lanzar error si ya está escuchando
        }
    }

    function stopListening() {
        if (!speechSupported || !isListening) return;
        try {
            recognition.stop();
        } catch (e) { /* ignorar */ }
    }

    // ── Input Manual ─────────────────────────────────────────────────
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
    sugToggle.addEventListener('click', function () {
        sugToggle.classList.toggle('is-open');
        sugList.classList.toggle('is-visible');
    });

    document.querySelectorAll('.voice-suggestion-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            const cmd = chip.getAttribute('data-cmd');
            textInput.value = cmd;
            showTranscript(cmd);
            processCommand(cmd);
        });
    });

    // ── Procesar Comando ─────────────────────────────────────────────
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
            if (!res.ok) throw new Error('Error en la respuesta del servidor');
            return res.json();
        })
        .then(function (data) {
            showLoading(false);

            // Mostrar mensaje
            const type = data.success ? 'success' : 'error';
            showResponse(data.message || 'Consulta completada.', type);

            // Mostrar tabla si hay datos
            if (data.data && data.data.length > 0 && data.columns && data.columns.length > 0) {
                renderResults(data.columns, data.data);
            }

            // Respuesta por voz
            speakResponse(data.message);
        })
        .catch(function (err) {
            showLoading(false);
            showResponse('Error al procesar el comando. Inténtalo de nuevo.', 'error');
            console.error('Voice query error:', err);
        });
    }

    // ── UI Helpers ───────────────────────────────────────────────────
    function showTranscript(text) {
        transcriptText.textContent = text;
        transcriptEl.classList.add('has-text');
    }

    function showResponse(message, type) {
        responseMsg.textContent = message;
        responseMsg.className = 'voice-response-message is-' + type;
        responseEl.classList.add('has-content');
    }

    function hideResponse() {
        responseEl.classList.remove('has-content');
    }

    function showLoading(show) {
        if (show) {
            loadingEl.classList.add('is-active');
        } else {
            loadingEl.classList.remove('is-active');
        }
    }

    function renderResults(columns, data) {
        // Header
        let headHtml = '<tr>';
        columns.forEach(function (col) {
            headHtml += '<th>' + escapeHtml(col) + '</th>';
        });
        headHtml += '</tr>';
        resultsHead.innerHTML = headHtml;

        // Body
        let bodyHtml = '';
        data.forEach(function (row) {
            bodyHtml += '<tr>';
            columns.forEach(function (col) {
                bodyHtml += '<td title="' + escapeHtml(String(row[col] ?? '—')) + '">' + escapeHtml(String(row[col] ?? '—')) + '</td>';
            });
            bodyHtml += '</tr>';
        });
        resultsBody.innerHTML = bodyHtml;
        resultsCount.textContent = data.length + ' resultado(s)';
        resultsEl.classList.add('has-data');
    }

    function hideResults() {
        resultsEl.classList.remove('has-data');
        resultsHead.innerHTML = '';
        resultsBody.innerHTML = '';
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.appendChild(document.createTextNode(text));
        return div.innerHTML;
    }

    // ── SpeechSynthesis ──────────────────────────────────────────────
    function speakResponse(text) {
        if (!window.speechSynthesis || !text) return;

        // Cancelar cualquier síntesis en progreso
        window.speechSynthesis.cancel();

        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = 'es-ES';
        utterance.rate = 1.05;
        utterance.pitch = 1;
        utterance.volume = 0.9;

        // Intentar usar una voz en español
        const voices = window.speechSynthesis.getVoices();
        const spanishVoice = voices.find(function (v) {
            return v.lang.startsWith('es');
        });
        if (spanishVoice) {
            utterance.voice = spanishVoice;
        }

        window.speechSynthesis.speak(utterance);
    }

    // Cargar voces (algunos navegadores las cargan de forma asíncrona)
    if (window.speechSynthesis) {
        window.speechSynthesis.onvoiceschanged = function () {
            window.speechSynthesis.getVoices();
        };
    }
})();
</script>
@endpush
