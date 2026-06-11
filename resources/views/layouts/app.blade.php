<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistema CUP FICCT')</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
        }

        header {
            background: #1f2937;
            color: white;
            padding: 15px 25px;
        }

        nav {
            background: #374151;
            padding: 10px 25px;
        }

        nav a {
            color: white;
            margin-right: 18px;
            text-decoration: none;
            font-size: 14px;
        }

        main {
            padding: 25px;
        }

        .card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.12);
        }

        h1, h2 {
            margin-top: 0;
        }
    </style>
    @stack('page_styles')
</head>
<body>
    <header>
        <h1>Sistema CUP FICCT</h1>
    </header>

    <nav>
        <a href="{{ route('login') }}">Login</a>
        <a href="{{ route('postulantes.registro') }}">Registro Postulante</a>
        <a href="{{ route('inscripcion.index') }}">Inscripcion</a>
        <a href="{{ route('academico.configuracion') }}">Academico</a>
        <a href="{{ route('docentes.index') }}">Docentes</a>
        <a href="{{ route('notas.index') }}">Notas</a>
        <a href="{{ route('reportes.index') }}">Reportes</a>
        <a href="{{ route('bitacora.index') }}">Bitacora</a>
    </nav>

    <main>
        @yield('content')
    </main>

    @stack('page_scripts')
</body>
</html>
