<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Iniciar sesión</title>
</head>
<body>

    <h1>Iniciar sesión</h1>

    <form action="validar.php" method="POST">

        <label>Correo electrónico:</label><br>
        <input type="email" name="email" required>
        <br><br>

        <label>Contraseña:</label><br>
        <input type="password" name="password" required>
        <br><br>

        <button type="submit">Entrar</button>

    </form>

    <p>¿No tienes cuenta? 
        <a href="registro.php">Registrarse</a>
    </p>

</body>
</html>
