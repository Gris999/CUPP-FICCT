<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña | CUP FICCT</title>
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
            --success-bg: rgba(44, 122, 50, 0.16);
            --success-border: rgba(81, 201, 105, 0.45);
            --success-text: #d5ffd9;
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

        .card {
            width: min(100%, 620px);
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

        .brand { text-align: center; }
        .badge {
            width: 150px; height: 150px; border-radius: 50%;
            margin: 0 auto 18px; position: relative; display: grid; place-items: center;
            background:
                radial-gradient(circle at 30% 25%, rgba(255, 255, 255, 0.26), transparent 24%),
                linear-gradient(180deg, #101821 0%, #0e1117 55%, #1d1510 100%);
            border: 3px solid rgba(255, 186, 90, 0.92);
            box-shadow: 0 0 0 3px rgba(255, 151, 27, 0.22), 0 0 24px rgba(255, 146, 37, 0.32);
        }
        .badge::before {
            content: ""; position: absolute; inset: 9px; border-radius: 50%;
            border: 1px solid rgba(255, 183, 99, 0.28);
        }
        .badge .cup { color: #ff5a0a; font-size: 1.7rem; font-weight: 800; letter-spacing: 0.08em; }
        .badge .ficct { color: #f5efe8; font-size: 0.95rem; font-weight: 800; letter-spacing: 0.12em; }
        .badge .star { color: #ffe0b6; font-size: 0.8rem; margin-top: 8px; }
        .badge .cap-svg { width: 54px; height: 40px; display: block; margin: 0 auto 2px; }

        h1 {
            margin: 0;
            font-size: 2.1rem;
            color: #ff7f22;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .subtitle {
            margin: 16px auto 0;
            max-width: 430px;
            text-align: center;
            color: var(--text-soft);
            font-size: 1rem;
            line-height: 1.55;
        }

        .message,
        .error-list,
        .dev-link {
            border-radius: 14px;
            padding: 14px 16px;
            margin-top: 24px;
        }

        .message {
            border: 1px solid var(--success-border);
            background: var(--success-bg);
            color: var(--success-text);
        }

        .error-list {
            border: 1px solid var(--danger-border);
            background: var(--danger-bg);
            color: var(--danger-text);
        }

        .dev-link {
            border: 1px solid rgba(255, 176, 79, 0.35);
            background: rgba(255, 145, 33, 0.08);
            color: #ffe7c6;
            overflow-wrap: anywhere;
        }

        .error-list ul, .dev-link p {
            margin: 0;
        }

        .form { margin-top: 28px; }
        label {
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
        .input-shell svg { width: 22px; height: 22px; color: rgba(255, 236, 218, 0.28); }

        .submit {
            width: 100%;
            margin-top: 28px;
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

        .back-link {
            margin-top: 22px;
            text-align: center;
        }

        .back-link a {
            color: #ffab42;
            text-decoration: none;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <main class="page">
        <section class="card">
            <div class="brand">
                <div class="badge" aria-hidden="true">
                    <div>
                        <svg class="cap-svg" viewBox="0 0 64 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M32 4 8 14l24 10 19-7.92V30h4V14L32 4Z" fill="#F6F1EA"/>
                            <path d="M18 21.5V30c0 2.52 6.27 6 14 6s14-3.48 14-6v-8.5L32 27 18 21.5Z" fill="#D8D2CA"/>
                            <path d="M55 29.5c0 3.35-1.57 6.57-4 8.5V30h4v-.5Z" fill="#C7852D"/>
                        </svg>
                        <div class="cup">CUP</div>
                        <div class="ficct">FICCT</div>
                        <div class="star">★</div>
                    </div>
                </div>

                <h1>Recuperar Contraseña</h1>
                <p class="subtitle">Ingresa tu correo para restablecer tu contraseña.</p>
            </div>

            @if (session('status'))
                <div class="message">{{ session('status') }}</div>
            @endif

            @if (session('reset_link'))
                <div class="dev-link">
                    <p><strong>Enlace de recuperación para pruebas:</strong></p>
                    <p>{{ session('reset_link') }}</p>
                </div>
            @endif

            @if ($errors->any())
                <div class="error-list" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form class="form" method="POST" action="{{ route('password.email') }}">
                @csrf
                <label for="email">Correo electrónico</label>
                <div class="input-shell">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M4 6.5h16a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-9a1 1 0 0 1 1-1Z"/>
                        <path d="m4 8 8 6 8-6"/>
                    </svg>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="ejemplo@correo.edu.pe" required>
                </div>

                <button class="submit" type="submit">Enviar enlace</button>
            </form>

            <p class="back-link">
                <a href="{{ route('login') }}">← Volver al inicio de sesión</a>
            </p>
        </section>
    </main>
</body>
</html>
