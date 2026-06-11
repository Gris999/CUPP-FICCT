@extends('layouts.dashboard')

@section('title', 'Nueva Inscripcion')
@section('section_name', 'CUP FICCT')
@section('section_description', 'Sistema de inscripcion')
@section('page_title', 'Nueva inscripcion')

@section('breadcrumb')
    @include('partials.dashboard.breadcrumb', [
        'items' => [
            ['label' => 'Inicio'],
            ['label' => 'Inscripcion y Pagos'],
            ['label' => 'Nueva inscripcion', 'active' => true],
        ],
    ])
@endsection

@section('flash_messages')
    @include('partials.dashboard.flash-messages', [
        'successKey' => 'inscripcion_status',
        'showDefaultErrors' => true,
    ])
@endsection

@push('page_styles')
<style>
    .hero-strip,
    .post-layout,
    .post-form-card,
    .post-block,
    .post-row,
    .post-doc-grid,
    .post-actions {
        display: grid;
        gap: 22px;
    }

    .hero-strip {
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: center;
        margin-top: 24px;
    }

    .hero-copy h2 {
        margin: 0 0 8px;
        font-size: 2rem;
    }

    .hero-copy p,
    .hero-badge small,
    .post-block p,
    .post-field label,
    .upload-drop small,
    .status-note,
    .lock-banner p,
    .doc-meta {
        color: var(--text-soft);
    }

    .hero-badge {
        min-width: 220px;
        padding: 18px 20px;
        border: 1px solid var(--border-soft);
        border-radius: 20px;
        background: rgba(15, 16, 20, 0.9);
        text-align: right;
    }

    .hero-badge strong {
        display: block;
        margin-top: 6px;
        font-size: 1.2rem;
    }

    .post-layout {
        margin-top: 24px;
    }

    .lock-banner {
        padding: 18px 20px;
        border: 1px solid rgba(255, 193, 94, 0.2);
        border-radius: 18px;
        background: rgba(64, 42, 18, 0.36);
    }

    .lock-banner strong {
        display: block;
        margin-bottom: 6px;
        color: #ffd08b;
    }

    .post-form-card {
        padding: 24px 24px 18px;
        border: 1px solid var(--border);
        border-radius: 24px;
        background: var(--bg-card);
        box-shadow: inset 0 0 0 1px rgba(255, 182, 93, 0.04);
    }

    .post-form-card h2,
    .post-block h3 {
        margin: 0;
    }

    .post-shell {
        display: grid;
        gap: 18px;
        margin-top: 18px;
    }

    .post-block {
        padding: 22px;
        border: 1px solid var(--border-soft);
        border-radius: 22px;
        background: rgba(12, 15, 20, 0.82);
    }

    .post-row {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
    }

    .post-row.two {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .post-field {
        display: grid;
        gap: 8px;
    }

    .post-field input,
    .post-field select,
    .post-field textarea {
        width: 100%;
        min-height: 54px;
        padding: 14px 16px;
        border: 1px solid var(--border-soft);
        border-radius: 16px;
        background: rgba(29, 23, 20, 0.88);
        color: var(--text-main);
        font: inherit;
    }

    .post-field textarea {
        min-height: 110px;
        resize: vertical;
    }

    .post-field input:disabled,
    .post-field select:disabled,
    .post-field textarea:disabled {
        opacity: 0.84;
        cursor: not-allowed;
    }

    .post-check {
        display: flex;
        gap: 12px;
        align-items: flex-start;
        padding: 16px 18px;
        border: 1px solid var(--border-soft);
        border-radius: 18px;
        background: rgba(15, 16, 20, 0.9);
    }

    .post-check input {
        margin-top: 3px;
    }

    .post-doc-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr));
        margin-top: 16px;
    }

    .doc-card {
        padding: 18px;
        border: 1px solid var(--border-soft);
        border-radius: 20px;
        background: rgba(15, 16, 20, 0.9);
    }

    .doc-icon {
        width: 42px;
        height: 42px;
        display: grid;
        place-items: center;
        border-radius: 14px;
        border: 1px solid rgba(255, 139, 31, 0.25);
        background: rgba(255, 139, 31, 0.1);
        color: #ffbf73;
        margin-bottom: 12px;
        font-size: 0.8rem;
        font-weight: 800;
        letter-spacing: 0.08em;
    }

    .doc-card strong {
        display: block;
        margin-bottom: 4px;
    }

    .doc-card p {
        margin: 0 0 12px;
        font-size: 0.92rem;
    }

    .upload-input {
        display: none;
    }

    .upload-drop {
        display: grid;
        place-items: center;
        min-height: 96px;
        padding: 16px;
        border: 1px dashed rgba(255, 139, 31, 0.42);
        border-radius: 16px;
        background: rgba(29, 23, 20, 0.44);
        text-align: center;
        cursor: pointer;
        transition: border-color 0.2s ease, background 0.2s ease;
    }

    .upload-drop:hover {
        border-color: rgba(255, 185, 108, 0.72);
        background: rgba(42, 30, 19, 0.58);
    }

    .upload-drop.is-hidden {
        display: none;
    }

    .upload-drop strong {
        margin-bottom: 4px;
        font-size: 0.95rem;
    }

    .upload-filename {
        margin-top: 10px;
        color: #ffd7a2;
        font-size: 0.84rem;
        line-height: 1.4;
        word-break: break-word;
    }

    .upload-preview {
        display: none;
        align-items: center;
        justify-content: center;
        margin-top: 12px;
        min-height: 116px;
        border-radius: 16px;
        border: 1px solid rgba(255, 139, 31, 0.18);
        background: rgba(18, 20, 25, 0.82);
        overflow: hidden;
    }

    .upload-preview.is-visible {
        display: flex;
    }

    .upload-preview img {
        width: 100%;
        max-height: 180px;
        object-fit: cover;
        display: block;
    }

    .upload-preview-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 92px;
        min-height: 92px;
        padding: 14px;
        border-radius: 20px;
        background: rgba(255, 139, 31, 0.12);
        color: #ffd296;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .upload-actions,
    .doc-links {
        display: none;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 12px;
    }

    .upload-actions.is-visible,
    .doc-links.is-visible {
        display: flex;
    }

    .upload-change,
    .upload-clear,
    .doc-link {
        min-height: 38px;
        padding: 0 14px;
        border-radius: 12px;
        font: inherit;
        font-weight: 700;
        cursor: pointer;
    }

    .upload-change,
    .doc-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid var(--border);
        color: var(--text-main);
        background: rgba(15, 16, 20, 0.88);
        text-decoration: none;
    }

    .upload-clear {
        border: 1px solid rgba(255, 125, 125, 0.26);
        color: #ffd7d7;
        background: rgba(146, 41, 41, 0.18);
    }

    .status-note strong {
        color: var(--text-main);
    }

    .post-actions {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        margin-top: 18px;
    }

    .post-button,
    .post-button-secondary {
        min-height: 56px;
        border-radius: 18px;
        font: inherit;
        font-weight: 800;
        cursor: pointer;
    }

    .post-button {
        border: 0;
        color: #fff8f0;
        background: linear-gradient(90deg, #ffc226 0%, #ff6a0f 100%);
        box-shadow: 0 10px 28px rgba(255, 117, 18, 0.28);
    }

    .post-button-secondary {
        border: 1px solid var(--border);
        color: var(--text-main);
        background: rgba(15, 16, 20, 0.88);
    }

    @media (max-width: 1180px) {
        .hero-strip,
        .post-row,
        .post-row.two,
        .post-doc-grid,
        .post-actions {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 760px) {
        .hero-badge {
            text-align: left;
        }
    }
</style>
@endpush

@section('content')
    @php($readOnly = ! $canEdit)

    <section class="hero-strip">
        <div class="hero-copy">
            <h2>Gestion de inscripcion de postulantes</h2>
            <p>Completa tus datos personales y adjunta los documentos requeridos para continuar con tu proceso.</p>
        </div>
        <div class="hero-badge">
            <small>Estado actual</small>
            <strong>{{ $inscripcion?->estado ?: 'SIN REGISTRO' }}</strong>
        </div>
    </section>

    <section class="post-layout">
        <article class="post-form-card">
            <form class="post-shell" method="POST" action="{{ route('inscripcion.borrador') }}" enctype="multipart/form-data">
                @csrf

                @if ($readOnly)
                    <div class="lock-banner">
                        <strong>Inscripcion temporalmente bloqueada</strong>
                        <p>{{ $lockMessage }}</p>
                    </div>
                @endif

                <section class="post-block">
                    <h3>Datos personales</h3>
                    <p>Completa y revisa tu informacion personal antes de enviar la inscripcion.</p>

                    <div class="post-row">
                        <div class="post-field">
                            <label for="documento_identidad">CI</label>
                            <input id="documento_identidad" name="documento_identidad" type="text" value="{{ old('documento_identidad', $user->documento_identidad) }}" placeholder="Ej: 12345678" @disabled($readOnly)>
                        </div>
                        <div class="post-field">
                            <label for="name">Nombres</label>
                            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" placeholder="Ingresa tus nombres" @disabled($readOnly)>
                        </div>
                        <div class="post-field">
                            <label for="apellidos">Apellidos</label>
                            <input id="apellidos" name="apellidos" type="text" value="{{ old('apellidos', $user->apellidos) }}" placeholder="Ingresa tus apellidos" @disabled($readOnly)>
                        </div>
                    </div>

                    <div class="post-row">
                        <div class="post-field">
                            <label for="fecha_nacimiento">Fecha de nacimiento</label>
                            <input id="fecha_nacimiento" name="fecha_nacimiento" type="date" value="{{ old('fecha_nacimiento', optional($user->fecha_nacimiento)->format('Y-m-d')) }}" @disabled($readOnly)>
                        </div>
                        <div class="post-field">
                            <label for="sexo">Sexo</label>
                            <select id="sexo" name="sexo" @disabled($readOnly)>
                                <option value="">Selecciona tu sexo</option>
                                @foreach ($sexos as $key => $label)
                                    <option value="{{ $key }}" @selected(old('sexo', $user->sexo) === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="post-field">
                            <label for="direccion">Direccion</label>
                            <input id="direccion" name="direccion" type="text" value="{{ old('direccion', $user->direccion) }}" placeholder="Ingresa tu direccion" @disabled($readOnly)>
                        </div>
                    </div>

                    <div class="post-row two">
                        <div class="post-field">
                            <label for="telefono">Telefono</label>
                            <input id="telefono" name="telefono" type="text" value="{{ old('telefono', $user->telefono) }}" placeholder="Ej: 70707070" @disabled($readOnly)>
                        </div>
                        <div class="post-field">
                            <label for="email">Correo electronico</label>
                            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" placeholder="ejemplo@correo.edu.pe" @disabled($readOnly)>
                        </div>
                    </div>

                    <div class="post-row two">
                        <div class="post-field">
                            <label for="colegio_procedencia">Colegio de procedencia</label>
                            <input id="colegio_procedencia" name="colegio_procedencia" type="text" value="{{ old('colegio_procedencia', $inscripcion?->colegio_procedencia) }}" placeholder="Ingresa el nombre de tu colegio" @disabled($readOnly)>
                        </div>
                        <div class="post-field">
                            <label for="ciudad_procedencia">Ciudad</label>
                            <select id="ciudad_procedencia" name="ciudad_procedencia" @disabled($readOnly)>
                                <option value="">Selecciona tu ciudad</option>
                                @foreach ($ciudades as $city)
                                    <option value="{{ $city }}" @selected(old('ciudad_procedencia', $inscripcion?->ciudad_procedencia) === $city)>{{ $city }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="post-row">
                        <div class="post-field">
                            <label for="turno_preferido">Turno preferido</label>
                            <select id="turno_preferido" name="turno_preferido" @disabled($readOnly)>
                                <option value="">Selecciona tu turno preferido</option>
                                @foreach ($turnos as $codigo => $nombre)
                                    <option value="{{ $codigo }}" @selected(old('turno_preferido', $inscripcion?->turno_preferido) === $codigo)>{{ $nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="post-row two">
                        <div class="post-field">
                            <label for="carrera_primera_opcion_id">Carrera de primera opcion</label>
                            <select id="carrera_primera_opcion_id" name="carrera_primera_opcion_id" data-first-career @disabled($readOnly)>
                                <option value="">Selecciona tu primera opcion</option>
                                @foreach ($carreras as $carrera)
                                    <option value="{{ $carrera->id }}" @selected((string) old('carrera_primera_opcion_id', $inscripcion?->carrera_primera_opcion_id) === (string) $carrera->id)>{{ $carrera->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="post-field">
                            <label for="carrera_segunda_opcion_id">Carrera de segunda opcion</label>
                            <select id="carrera_segunda_opcion_id" name="carrera_segunda_opcion_id" data-second-career @disabled($readOnly)>
                                <option value="">Selecciona tu segunda opcion</option>
                                @foreach ($carreras as $carrera)
                                    <option value="{{ $carrera->id }}" @selected((string) old('carrera_segunda_opcion_id', $inscripcion?->carrera_segunda_opcion_id) === (string) $carrera->id)>{{ $carrera->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </section>

                <section class="post-block">
                    <h3>Documentos requeridos</h3>
                    <p>Adjunta los documentos solicitados en formato PDF, JPG o PNG. Tamano maximo por archivo: 5 MB.</p>

                    <div class="post-doc-grid">
                        @foreach ($requisitos as $requisito)
                            @php($documento = $documentos->get($requisito->id))
                            @php($hasStoredFile = $documento && filled($documento->archivo))
                            <article class="doc-card">
                                <div class="doc-icon">DOC</div>
                                <strong>{{ $requisito->nombre }}{{ $requisito->obligatorio ? '' : ' (opcional)' }}</strong>
                                <p>{{ $requisito->descripcion }}</p>

                                @if ($readOnly)
                                    <div class="doc-meta">
                                        {{ $hasStoredFile ? 'Documento enviado y pendiente de revision.' : 'No existe un archivo asociado a este requisito.' }}
                                    </div>

                                    @if ($hasStoredFile)
                                        <div class="doc-links is-visible">
                                            <a class="doc-link" href="{{ route('documentos.show', $documento) }}" target="_blank" rel="noopener">Ver archivo</a>
                                            <a class="doc-link" href="{{ route('documentos.download', $documento) }}">Descargar</a>
                                        </div>
                                    @endif
                                @else
                                    <input
                                        id="documento_{{ $requisito->id }}"
                                        class="upload-input"
                                        type="file"
                                        name="documentos[{{ $requisito->id }}]"
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        data-file-input
                                    >
                                    <label class="upload-drop" for="documento_{{ $requisito->id }}">
                                        <div>
                                            <strong>{{ $hasStoredFile ? 'Reemplazar archivo' : 'Seleccionar archivo' }}</strong>
                                            <small>{{ $hasStoredFile ? 'Ya existe un archivo cargado para este requisito. Haz clic para cambiarlo.' : 'Haz clic para buscarlo en tu equipo.' }}</small>
                                        </div>
                                    </label>
                                    <div class="upload-filename" data-file-name>
                                        {{ $hasStoredFile ? 'Archivo cargado previamente.' : 'Ningun archivo seleccionado.' }}
                                    </div>
                                    <div class="upload-preview" data-file-preview></div>
                                    <div class="upload-actions" data-file-actions>
                                        <label class="upload-change" for="documento_{{ $requisito->id }}">Cambiar archivo</label>
                                        <button class="upload-clear" type="button" data-file-clear>Quitar archivo</button>
                                    </div>
                                @endif

                                @error('documentos.'.$requisito->id)
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            </article>
                        @endforeach
                    </div>
                </section>

                <section class="post-block">
                    <div class="post-field">
                        <label for="observaciones">Observaciones</label>
                        <textarea id="observaciones" name="observaciones" placeholder="Ingresa cualquier observacion adicional que quieras dejar registrada" @disabled($readOnly)>{{ old('observaciones', $inscripcion?->observaciones) }}</textarea>
                    </div>

                    <label class="post-check" for="confirmo_datos">
                        <input id="confirmo_datos" name="confirmo_datos" type="checkbox" value="1" @checked(old('confirmo_datos', $inscripcion?->confirmo_datos)) @disabled($readOnly)>
                        <span>Declaro que la informacion registrada es verdadera y puede ser utilizada para continuar con el proceso de inscripcion.</span>
                    </label>

                    <div class="status-note">
                        Codigo de postulante: <strong>{{ $postulante->codigo_postulante }}</strong>
                        @if ($inscripcion?->codigo_inscripcion)
                            | Codigo de inscripcion: <strong>{{ $inscripcion->codigo_inscripcion }}</strong>
                        @endif
                    </div>

                    <div class="post-actions">
                        @if ($readOnly)
                            <a class="post-button-secondary" href="{{ route('postulante.dashboard') }}" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none;">Volver al dashboard</a>
                            <a class="post-button" href="{{ route('inscripcion.estado') }}" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none;">Ver estado de inscripcion</a>
                        @else
                            <button class="post-button-secondary" type="submit">Guardar borrador</button>
                            <button class="post-button" type="submit" formaction="{{ route('inscripcion.enviar') }}">Enviar inscripcion</button>
                        @endif
                    </div>
                </section>
            </form>
        </article>
    </section>
@endsection

@push('page_scripts')
<script>
    (function () {
        const firstCareer = document.querySelector('[data-first-career]');
        const secondCareer = document.querySelector('[data-second-career]');

        function syncCareerOptions() {
            if (!firstCareer || !secondCareer) {
                return;
            }

            const firstValue = firstCareer.value;

            Array.from(secondCareer.options).forEach(function (option) {
                if (!option.value) {
                    option.disabled = false;
                    return;
                }

                option.disabled = option.value === firstValue;
            });

            if (firstValue && secondCareer.value === firstValue) {
                secondCareer.value = '';
            }
        }

        firstCareer?.addEventListener('change', syncCareerOptions);
        syncCareerOptions();

        document.querySelectorAll('[data-file-input]').forEach(function (input) {
            const card = input.closest('.doc-card');
            const fileNameBox = card?.querySelector('[data-file-name]');
            const previewBox = card?.querySelector('[data-file-preview]');
            const uploadDrop = card?.querySelector('.upload-drop');
            const actionsBox = card?.querySelector('[data-file-actions]');
            const clearButton = card?.querySelector('[data-file-clear]');

            function resetPreview() {
                if (!fileNameBox || !previewBox || !uploadDrop || !actionsBox) {
                    return;
                }

                input.value = '';
                fileNameBox.textContent = 'Ningun archivo seleccionado.';
                previewBox.innerHTML = '';
                previewBox.classList.remove('is-visible');
                actionsBox.classList.remove('is-visible');
                uploadDrop.classList.remove('is-hidden');
            }

            input.addEventListener('change', function () {
                if (!fileNameBox || !previewBox || !uploadDrop || !actionsBox) {
                    return;
                }

                if (input.files && input.files.length > 0) {
                    const file = input.files[0];
                    fileNameBox.textContent = file.name;
                    uploadDrop.classList.add('is-hidden');
                    actionsBox.classList.add('is-visible');

                    if (file.type.startsWith('image/')) {
                        const reader = new FileReader();

                        reader.onload = function (event) {
                            previewBox.innerHTML = '<img src="' + event.target.result + '" alt="Vista previa del documento">';
                            previewBox.classList.add('is-visible');
                        };

                        reader.readAsDataURL(file);
                    } else {
                        previewBox.innerHTML = '<div class="upload-preview-badge">' + (file.type.includes('pdf') ? 'PDF' : 'Archivo') + '</div>';
                        previewBox.classList.add('is-visible');
                    }
                } else {
                    resetPreview();
                }
            });

            clearButton?.addEventListener('click', resetPreview);
        });
    })();
</script>
@endpush
