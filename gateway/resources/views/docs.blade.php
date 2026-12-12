<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>API de Papiers</title>
</head>
<body style="max-width: 640px; margin: 48px auto; padding: 0 16px; font-family: Arial, sans-serif; line-height: 1.7; color: #16233a">
    <h1>API de Papiers</h1>
    <p>Para probar las operaciones: ejecuta <code>POST /auth/login</code> en ms-identity, copia el <code>access_token</code> y pégalo en el botón <em>Authorize</em> de cada página.</p>
    <ul>
        @foreach ($servicios as $s)
            <li><a href="/api/{{ $s }}/docs">ms-{{ $s }}</a> · <a href="/api/{{ $s }}/openapi.yaml">openapi.yaml</a></li>
        @endforeach
    </ul>
</body>
</html>
