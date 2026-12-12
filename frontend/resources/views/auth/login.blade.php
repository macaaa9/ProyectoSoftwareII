<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0b1b2b">
    <title>Iniciar sesión | Papiers</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>

<div class="topprogress" id="topprogress" aria-hidden="true"></div>

<div class="auth">

    <section class="auth__brand" aria-hidden="true">
        <div class="logo-row">
            <x-logo />
            Papiers
        </div>

        <div>
            <h2>Tu papelería,<br>siempre bajo control.</h2>
            <p>Productos, existencias y movimientos de inventario en un solo lugar.</p>

            <ul class="auth__points">
                <li><span class="tile"><x-icon name="warehouse" :size="18" /></span> Existencias actualizadas en tiempo real</li>
                <li><span class="tile"><x-icon name="alert" :size="18" /></span> Alertas de stock bajo y productos agotados</li>
                <li><span class="tile"><x-icon name="clipboard" :size="18" /></span> Kardex con el historial de cada movimiento</li>
            </ul>
        </div>

        <p style="font-size: 0.8rem; color: #7f93b0">Sistema de gestión de inventarios</p>
    </section>

    <main class="auth__form">
        <div class="auth__card">

            <div class="auth__mobile-logo"><x-logo /> Papiers</div>

            <h1>Iniciar sesión</h1>
            <p>Ingresa con tu cuenta para continuar.</p>

            @if ($errors->any())
                <div class="form-error" role="alert">
                    <x-icon name="alert" :size="18" />
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form action="{{ route('login.authenticate') }}" method="POST">
                @csrf

                <label class="label" for="email">Correo electrónico</label>
                <input class="input" id="email" type="email" name="email" placeholder="Ingrese su correo"
                       value="{{ old('email') }}" autocomplete="username" required autofocus>

                <label class="label" for="password">Contraseña</label>
                <input class="input" id="password" type="password" name="password" placeholder="Ingrese su contraseña"
                       autocomplete="current-password" required>

                <button type="submit" class="btn btn--primary">Iniciar sesión</button>
            </form>

        </div>
    </main>

</div>

</body>
</html>
