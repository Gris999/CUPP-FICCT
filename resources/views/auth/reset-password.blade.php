<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva Contraseña | CUP FICCT</title>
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
            margin: 0; min-height: 100vh;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-main);
            background:
                radial-gradient(circle at 50% 125%, rgba(255, 105, 16, 0.52), transparent 32%),
                radial-gradient(circle at 18% 100%, rgba(255, 122, 0, 0.24), transparent 25%),
                radial-gradient(circle at 82% 12%, rgba(29, 88, 139, 0.18), transparent 28%),
                linear-gradient(180deg, #050d17 0%, #07101a 48%, #130d0a 100%);
        }
        .page { min-height: 100vh; display: grid; place-items: center; padding: 32px 16px; }
        .card {
            width: min(100%, 620px);
            padding: 34px;
            border: 1px solid rgba(255, 136, 31, 0.9);
            border-radius: 22px;
            background: linear-gradient(180deg, rgba(34, 28, 27, 0.28), rgba(10, 12, 17, 0.46)), var(--bg-card);
            box-shadow: 0 18px 60px rgba(0, 0, 0, 0.45);
        }
        h1 {
            margin: 0 0 12px;
            font-size: 2rem;
            color: #ff7f22;
            text-transform: uppercase;
            text-align: center;
        }
        .subtitle { margin: 0 auto 24px; max-width: 420px; text-align: center; color: var(--text-soft); line-height: 1.55; }
        .error-list {
            border-radius: 14px; border: 1px solid var(--danger-border); background: var(--danger-bg);
            color: var(--danger-text); padding: 14px 16px; margin-bottom: 24px;
        }
        .error-list ul { margin: 0; padding-left: 18px; }
        label { display: block; margin-bottom: 10px; color: #fff4ec; }
        .field + .field { margin-top: 18px; }
        .input-shell {
            display: flex; align-items: center; gap: 12px; min-height: 58px; padding: 0 16px;
            border-radius: 16px; border: 1px solid var(--field-border);
            background: linear-gradient(180deg, rgba(31, 26, 24, 0.96), var(--field-bg));
        }
        .input-shell input {
            width: 100%; border: 0; outline: 0; background: transparent; color: var(--text-main); font-size: 1rem;
        }
        .input-shell svg { width: 22px; height: 22px; color: rgba(255, 236, 218, 0.28); }
        .submit {
            width: 100%; margin-top: 28px; border: 0; border-radius: 18px; min-height: 58px;
            font-size: 1.04rem; font-weight: 800; letter-spacing: 0.07em; text-transform: uppercase; color: #fffaf4;
            cursor: pointer; background: linear-gradient(90deg, var(--accent-start), var(--accent-end));
            box-shadow: 0 12px 28px rgba(255, 121, 20, 0.28), 0 0 18px rgba(255, 171, 37, 0.28);
        }
    </style>
</head>
<body>
    <main class="page">
        <section class="card">
            <h1>Nueva Contraseña</h1>
            <p class="subtitle">Define una nueva contraseña para tu cuenta y confirma el cambio para volver a iniciar sesión.</p>

            @if ($errors->any())
                <div class="error-list" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="field">
                    <label for="email">Correo electrónico</label>
                    <div class="input-shell">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M4 6.5h16a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-9a1 1 0 0 1 1-1Z"/>
                            <path d="m4 8 8 6 8-6"/>
                        </svg>
                        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required>
                    </div>
                </div>

                <div class="field">
                    <label for="password">Nueva contraseña</label>
                    <div class="input-shell">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M7 10V7a5 5 0 1 1 10 0v3"/>
                            <rect x="4" y="10" width="16" height="10" rx="2"/>
                            <path d="M12 14v2"/>
                        </svg>
                        <input id="password" name="password" type="password" placeholder="Ingresa tu nueva contraseña" required>
                    </div>
                </div>

                <div class="field">
                    <label for="password_confirmation">Confirmar contraseña</label>
                    <div class="input-shell">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M7 10V7a5 5 0 1 1 10 0v3"/>
                            <rect x="4" y="10" width="16" height="10" rx="2"/>
                            <path d="M12 14v2"/>
                        </svg>
                        <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Confirma tu nueva contraseña" required>
                    </div>
                </div>

                <button class="submit" type="submit">Restablecer contraseña</button>
            </form>
        </section>
    </main>
</body>
</html>
