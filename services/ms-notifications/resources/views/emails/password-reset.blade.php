<!DOCTYPE html>
<html lang="es">
<body style="margin: 0; padding: 32px 16px; background: #f3f5f9; font-family: Arial, sans-serif; color: #16233a">
    <div style="max-width: 480px; margin: 0 auto; padding: 32px; background: #ffffff; border: 1px solid #e1e7f0; border-radius: 16px">
        <p style="margin: 0 0 20px; font-size: 20px; font-weight: bold">Papiers</p>
        <p>Hola, {{ $name }}:</p>
        <p>Usa este código para elegir una contraseña nueva:</p>
        <p style="margin: 24px 0; padding: 16px; background: #eef3ff; border-radius: 12px; text-align: center; font-family: monospace; font-size: 28px; font-weight: bold; letter-spacing: 4px; color: #1d46c9">{{ $code }}</p>
        <p>Sirve una sola vez y vence en {{ $minutes }} minutos.</p>
        <p style="margin-bottom: 0; color: #64748b; font-size: 14px">Si no lo pediste, ignora este mensaje: tu contraseña no cambia. No compartas el código con nadie.</p>
    </div>
</body>
</html>
