<?php
require_once "includes/conexion.php";

$error = "";
$mensaje = "";

$consulta = "SELECT id FROM usuarios WHERE rol = 'administrador' LIMIT 1";
$resultado = mysqli_query($conexion, $consulta);
$adminExiste = mysqli_num_rows($resultado) > 0;

if ($_SERVER["REQUEST_METHOD"] === "POST" && !$adminExiste) {

    $nombre = trim($_POST["nombre"]);
    $apellidos = trim($_POST["apellidos"]);
    $correo = trim($_POST["correo"]);
    $usuario = trim($_POST["usuario"]);
    $password = $_POST["password"];

    if (strlen($password) < 8) {

        $error = "La contraseña debe tener al menos 8 caracteres.";

    } else {

        $password_segura = password_hash($password, PASSWORD_DEFAULT);

        $consulta = "INSERT INTO usuarios
            (nombre, apellidos, correo, usuario, password, rol, estado)
            VALUES (?, ?, ?, ?, ?, 'administrador', 'activo')";

        $stmt = mysqli_prepare($conexion, $consulta);

        mysqli_stmt_bind_param(
            $stmt,
            "sssss",
            $nombre,
            $apellidos,
            $correo,
            $usuario,
            $password_segura
        );

        if (mysqli_stmt_execute($stmt)) {
            $mensaje = "Administrador creado correctamente.";
            $adminExiste = true;
        } else {
            $error = "No se pudo crear la cuenta. Verifica que el correo y usuario no estén registrados.";
        }

        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear administrador - MecaGest</title>
</head>
<body>

    <h1>Crear primer administrador</h1>

    <?php if ($adminExiste): ?>

        <p>Ya existe una cuenta de administrador. No es posible crear otra desde esta página.</p>

    <?php else: ?>

        <form method="POST">

            <label>Nombre:</label>
            <input type="text" name="nombre" required>

            <label>Apellidos:</label>
            <input type="text" name="apellidos" required>

            <label>Correo electrónico:</label>
            <input type="email" name="correo" required>

            <label>Nombre de usuario:</label>
            <input type="text" name="usuario" required>

            <label>Contraseña:</label>
            <input type="password" name="password" minlength="8" required>

            <button type="submit">Crear administrador</button>

        </form>

    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <p><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <?php if ($mensaje !== ""): ?>
        <p><?php echo htmlspecialchars($mensaje); ?></p>
        <a href="login_administrador.php">Ir al inicio de sesión</a>
    <?php endif; ?>

</body>
</html>
