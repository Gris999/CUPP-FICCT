<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Cuenta | CUP FICCT</title>
    <style>
        :root {
            color-scheme: dark;
            --bg-card: rgba(20, 19, 22, 0.86);
            --text-main: #f6efe7;
            --text-soft: #d4c8be;
            --text-muted: #907f74;
            --accent-start: #ffca1d;
            --accent-end: #ff5a0a;
            --field-bg: rgba(18, 16, 19, 0.9);
            --field-border: rgba(255, 125, 32, 0.4);
            --danger-bg: rgba(164, 28, 28, 0.16);
            --danger-border: rgba(255, 119, 119, 0.45);
            --danger-text: #ffd2d2;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-main);
            background:
                radial-gradient(circle at 50% 125%, rgba(255, 105, 16, 0.52), transparent 32%),
                radial-gradient(circle at 18% 100%, rgba(255, 122, 0, 0.24), transparent 25%),
                radial-gradient(circle at 82% 12%, rgba(29, 88, 139, 0.18), transparent 28%),
                linear-gradient(180deg, #050d17 0%, #07101a 48%, #130d0a 100%);
            overflow-x: hidden;
            position: relative;
        }

        body::before,
        body::after {
            content: "";
            position: fixed;
            inset: 0;
            pointer-events: none;
        }

        body::before {
            background:
                radial-gradient(circle at 12% 26%, rgba(255, 119, 0, 0.22) 0, transparent 1%),
                radial-gradient(circle at 26% 68%, rgba(255, 119, 0, 0.25) 0, transparent 1.2%),
                radial-gradient(circle at 72% 30%, rgba(255, 119, 0, 0.2) 0, transparent 1%),
                radial-gradient(circle at 86% 58%, rgba(255, 119, 0, 0.25) 0, transparent 1.3%),
                radial-gradient(circle at 64% 78%, rgba(255, 119, 0, 0.22) 0, transparent 1%);
            opacity: 0.85;
            filter: blur(1px);
        }

        body::after {
            background: linear-gradient(180deg, rgba(0, 0, 0, 0.12), rgba(0, 0, 0, 0.32));
        }

        .page {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 32px 16px;
            position: relative;
            z-index: 1;
        }

        .register-card {
            width: min(100%, 640px);
            padding: 34px 34px 30px;
            border: 1px solid rgba(255, 136, 31, 0.9);
            border-radius: 22px;
            background:
                linear-gradient(180deg, rgba(34, 28, 27, 0.28), rgba(10, 12, 17, 0.46)),
                var(--bg-card);
            box-shadow:
                0 0 0 1px rgba(255, 173, 94, 0.08) inset,
                0 18px 60px rgba(0, 0, 0, 0.45),
                0 0 40px rgba(255, 123, 0, 0.08);
            backdrop-filter: blur(12px);
        }

        .brand {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 16px;
        }

        .brand-badge {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            position: relative;
            display: grid;
            place-items: center;
            background:
                radial-gradient(circle at 30% 25%, rgba(255, 255, 255, 0.26), transparent 24%),
                linear-gradient(180deg, #101821 0%, #0e1117 55%, #1d1510 100%);
            border: 3px solid rgba(255, 186, 90, 0.92);
            box-shadow:
                0 0 0 3px rgba(255, 151, 27, 0.22),
                0 0 24px rgba(255, 146, 37, 0.32);
        }

        .brand-badge::before {
            content: "";
            position: absolute;
            inset: 9px;
            border-radius: 50%;
            border: 1px solid rgba(255, 183, 99, 0.28);
        }

        .brand-badge span {
            display: block;
            line-height: 0.92;
            text-align: center;
        }

        .cap-svg {
            width: 54px;
            height: 40px;
            margin: 0 auto 2px;
            display: block;
            filter: drop-shadow(0 2px 6px rgba(0, 0, 0, 0.35));
        }

        .cup {
            font-size: 1.7rem;
            letter-spacing: 0.08em;
            color: var(--accent-end);
            font-weight: 800;
        }

        .ficct {
            font-size: 0.95rem;
            letter-spacing: 0.12em;
            color: #f5efe8;
            font-weight: 800;
        }

        .star {
            margin-top: 8px;
            font-size: 0.8rem;
            color: #ffe0b6;
            letter-spacing: 0.06em;
        }

        .brand-copy {
            max-width: 520px;
        }

        .brand-copy p {
            margin: 0;
            font-size: 0.9rem;
            line-height: 1.55;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            color: var(--text-soft);
        }

        .brand-copy h1,
        .form-title {
            margin: 14px 0 0;
            color: #ff7f22;
            font-weight: 800;
        }

        .brand-copy h1 {
            font-size: 2rem;
            letter-spacing: 0.05em;
            position: relative;
            display: inline-block;
            padding: 0 18px;
        }

        .brand-copy h1::before,
        .brand-copy h1::after {
            content: "";
            position: absolute;
            top: 50%;
            width: 130px;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255, 132, 24, 0.65), transparent);
        }

        .brand-copy h1::before { right: 100%; margin-right: 12px; }
        .brand-copy h1::after { left: 100%; margin-left: 12px; }

        .form-title {
            margin-top: 24px;
            text-align: center;
            font-size: 2.2rem;
        }

        .error-list,
        .password-help {
            border-radius: 14px;
            padding: 14px 16px;
            margin: 22px 0 0;
        }

        .error-list {
            border: 1px solid var(--danger-border);
            background: var(--danger-bg);
            color: var(--danger-text);
        }

        .password-help {
            border: 1px solid rgba(255, 171, 66, 0.22);
            background: rgba(255, 139, 31, 0.1);
            color: #ffe0b3;
            font-size: 0.92rem;
            line-height: 1.55;
        }

        .error-list ul,
        .password-help ul {
            margin: 0;
            padding-left: 18px;
        }

        .form { margin-top: 28px; }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px 16px;
        }

        .field.full { grid-column: 1 / -1; }

        .field label {
            display: block;
            margin-bottom: 10px;
            font-size: 0.98rem;
            color: #fff4ec;
        }

        .input-shell {
            display: flex;
            align-items: center;
            gap: 12px;
            min-height: 58px;
            padding: 0 16px;
            border-radius: 16px;
            border: 1px solid var(--field-border);
            background: linear-gradient(180deg, rgba(31, 26, 24, 0.96), var(--field-bg));
            box-shadow: inset 0 0 0 1px rgba(255, 162, 91, 0.04);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .input-shell:focus-within {
            border-color: rgba(255, 176, 79, 0.95);
            box-shadow: 0 0 0 4px rgba(255, 135, 29, 0.12);
        }

        .input-shell svg {
            width: 22px;
            height: 22px;
            flex: 0 0 auto;
            color: rgba(255, 236, 218, 0.28);
        }

        .input-shell input {
            width: 100%;
            border: 0;
            outline: 0;
            background: transparent;
            color: var(--text-main);
            font-size: 1rem;
        }

        .input-shell input::placeholder { color: var(--text-muted); }

        .input-shell input[type="password"]::-ms-reveal,
        .input-shell input[type="password"]::-ms-clear {
            display: none;
        }

        .password-toggle {
            border: 0;
            background: transparent;
            color: rgba(255, 236, 218, 0.4);
            padding: 0;
            cursor: pointer;
            display: inline-grid;
            place-items: center;
        }

        .password-toggle:hover { color: rgba(255, 236, 218, 0.78); }

        .field-error {
            margin: 8px 2px 0;
            color: #ffb8b8;
            font-size: 0.9rem;
        }

        .submit {
            width: 100%;
            margin-top: 22px;
            border: 0;
            border-radius: 18px;
            min-height: 58px;
            font-size: 1.04rem;
            font-weight: 800;
            letter-spacing: 0.07em;
            text-transform: uppercase;
            color: #fffaf4;
            cursor: pointer;
            background: linear-gradient(90deg, var(--accent-start), var(--accent-end));
            box-shadow: 0 12px 28px rgba(255, 121, 20, 0.28), 0 0 18px rgba(255, 171, 37, 0.28);
        }

        .footer-link {
            margin-top: 22px;
            text-align: center;
            color: var(--text-soft);
            font-size: 0.98rem;
        }

        .footer-link a {
            margin-left: 6px;
            color: #ffab42;
            text-decoration: none;
            font-weight: 700;
        }

        .footer-link a:hover { color: #ffd061; }

        @media (max-width: 720px) {
            .register-card {
                padding: 26px 18px 24px;
                border-radius: 18px;
            }

            .brand-badge {
                width: 124px;
                height: 124px;
            }

            .brand-copy h1 {
                font-size: 1.6rem;
            }

            .brand-copy h1::before,
            .brand-copy h1::after {
                width: 72px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 520px) {
            .brand-copy h1::before,
            .brand-copy h1::after {
                display: none;
            }

            .brand-copy p {
                font-size: 0.84rem;
            }
        }
    </style>
</head>
<body>
    <main class="page">
        <section class="register-card" aria-labelledby="register-title">
            <div class="brand">
                <div class="brand-badge" aria-hidden="true">
                    <div>
                        <svg class="cap-svg" viewBox="0 0 64 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M32 4 8 14l24 10 19-7.92V30h4V14L32 4Z" fill="#F6F1EA"/>
                            <path d="M18 21.5V30c0 2.52 6.27 6 14 6s14-3.48 14-6v-8.5L32 27 18 21.5Z" fill="#D8D2CA"/>
                            <path d="M55 29.5c0 3.35-1.57 6.57-4 8.5V30h4v-.5Z" fill="#C7852D"/>
                        </svg>
                        <span class="cup">CUP</span>
                        <span class="ficct">FICCT</span>
                        <span class="star">★</span>
                    </div>
                </div>

                <div class="brand-copy">
                    <h1>CUP FICCT</h1>
                </div>
            </div>

            <h2 class="form-title" id="register-title">Registrar cuenta</h2>

            @if ($errors->any())
                <div class="error-list" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif


            <form class="form" method="POST" action="{{ route('postulantes.store') }}">
                @csrf

                <div class="form-grid">
                    <div class="field">
                        <label for="name">Nombres</label>
                        <div class="input-shell">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="8" r="4"/></svg>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Nombres" required>
                        </div>
                        @error('name')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field">
                        <label for="apellidos">Apellidos</label>
                        <div class="input-shell">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="8" r="4"/></svg>
                            <input id="apellidos" name="apellidos" type="text" value="{{ old('apellidos') }}" placeholder="Apellidos" required>
                        </div>
                        @error('apellidos')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field">
                        <label for="documento_identidad">CI</label>
                        <div class="input-shell">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h4M7 14h6M17 10h.01"/></svg>
                            <input id="documento_identidad" name="documento_identidad" type="text" value="{{ old('documento_identidad') }}" placeholder="Ej: 12345678 LP" required>
                        </div>
                        @error('documento_identidad')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field">
                        <label for="telefono">Telefono</label>
                        <div class="input-shell">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 16.92V20a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2H7.2a2 2 0 0 1 2 1.72l.36 2.57a2 2 0 0 1-.57 1.73L7.1 9.9a16 16 0 0 0 7 7l1.88-1.89a2 2 0 0 1 1.74-.56l2.56.36A2 2 0 0 1 22 16.92Z"/></svg>
                            <input id="telefono" name="telefono" type="text" value="{{ old('telefono') }}" placeholder="Ej: +591 71234567" required>
                        </div>
                        @error('telefono')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field full">
                        <label for="email">Correo electronico</label>
                        <div class="input-shell">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 6.5h16a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-9a1 1 0 0 1 1-1Z"/><path d="m4 8 8 6 8-6"/></svg>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="Ej: ejemplo@correo.edu.pe" required>
                        </div>
                        @error('email')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field full">
                        <label for="direccion">Direccion</label>
                        <div class="input-shell">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21s-6-4.35-6-10a6 6 0 1 1 12 0c0 5.65-6 10-6 10Z"/><circle cx="12" cy="11" r="2.5"/></svg>
                            <input id="direccion" name="direccion" type="text" value="{{ old('direccion') }}" placeholder="Direccion actual" required>
                        </div>
                        @error('direccion')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field">
                        <label for="password">Contraseña</label>
                        <div class="input-shell">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 10V7a5 5 0 1 1 10 0v3"/><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M12 14v2"/></svg>
                            <input id="password" name="password" type="password" placeholder="Contraseña" required>
                            <button class="password-toggle" type="button" data-toggle-password="password" aria-label="Mostrar u ocultar contrase\u00f1a">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        @error('password')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field">
                        <label for="password_confirmation">Confirmar contraseña</label>
                        <div class="input-shell">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 10V7a5 5 0 1 1 10 0v3"/><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M12 14v2"/></svg>
                            <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Confirmar contraseña" required>
                            <button class="password-toggle" type="button" data-toggle-password="password_confirmation" aria-label="Mostrar u ocultar confirmacion de contrase\u00f1a">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                <button class="submit" type="submit">Crear cuenta</button>
            </form>

            <p class="footer-link">
                ¿Ya tienes cuenta?
                <a href="{{ route('login') }}">Iniciar sesion -></a>
            </p>
        </section>
    </main>

    <script>
        document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
            button.addEventListener('click', function () {
                const targetId = button.getAttribute('data-toggle-password');
                const input = document.getElementById(targetId);

                if (! input) {
                    return;
                }

                input.type = input.type === 'password' ? 'text' : 'password';
            });
        });
    </script>
</body>
</html>
