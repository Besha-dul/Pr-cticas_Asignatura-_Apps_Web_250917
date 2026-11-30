<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro de usuarios</title>
</head>
<body>

    <h1>Registrar usuario</h1>

    <form action="guardar_usuario.php" method="POST">

        <label>Nombre completo:</label><br>
        <input type="text" name="nombre" required>
        <br><br>

        <label>Correo electrónico:</label><br>
        <input type="email" name="email" required>
        <br><br>

        <label>Contraseña:</label><br>
        <input type="password" name="password" required>
        <br><br>

        <label>Confirmar contraseña:</label><br>
        <input type="password" name="confirmar" required>
        <br><br>

        <button type="submit">Registrarme</button>

    </form>

    <p><a href="index.php">Volver al inicio de sesión</a></p>

</body>
</html>
