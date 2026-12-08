<!DOCTYPE html>
<html lang="es">
<body style="font-family: Arial, sans-serif; color: #2b1d14;">
    <h2>Verificación en dos pasos</h2>
    <p>Hola, {{ $usuario->nombre }}:</p>
    <p>Usa este código para terminar de entrar a CaféSync:</p>
    <p style="font-size: 32px; letter-spacing: 6px; font-weight: bold;">{{ $codigo }}</p>
    <p>El código vence en {{ $minutosVigencia }} minutos y solo funciona una vez. Si no intentaste entrar, cambia tu contraseña y avisa a tu gerente.</p>
</body>
</html>
