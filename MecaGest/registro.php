<?php
require_once "includes/conexion.php";

$error = "";
$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombre"]);
    $apellidos = trim($_POST["apellidos"]);
    $correo = trim($_POST["correo"]);
    $telefono = trim($_POST["telefono"]);
    $password = $_POST["password"];

    if (strlen($password) < 8) {

        $error = "La contraseña debe tener al menos 8 caracteres.";

    } else {

        $consulta = "SELECT id FROM usuarios WHERE correo = ?";
        $stmt = mysqli_prepare($conexion, $consulta);

        mysqli_stmt_bind_param($stmt, "s", $correo);
        mysqli_stmt_execute($stmt);

        $resultado = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($resultado) > 0) {

            $error = "Este correo electrónico ya está registrado.";

        } else {

            $password_segura = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $consulta = "INSERT INTO usuarios
                (nombre, apellidos, correo, telefono, password, rol, estado)
                VALUES (?, ?, ?, ?, ?, 'cliente', 'activo')";

            $stmt = mysqli_prepare($conexion, $consulta);

            mysqli_stmt_bind_param(
                $stmt,
                "sssss",
                $nombre,
                $apellidos,
                $correo,
                $telefono,
                $password_segura
            );

            if (mysqli_stmt_execute($stmt)) {

                $mensaje = "¡Registro exitoso! Ya puedes iniciar sesión.";

            } else {

                $error = "Ocurrió un error al realizar el registro.";

            }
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

    <title>Registro de clientes - MecaGest</title>

    <link rel="stylesheet" href="css/estilos.css?v=5">
</head>

<body>

    <h1>Registro de clientes</h1>

    <form method="POST" action="">

        <label for="nombre">Nombre:</label>
        <input
            type="text"
            id="nombre"
            name="nombre"
            autocomplete="given-name"
            required
        >

        <label for="apellidos">Apellidos:</label>
        <input
            type="text"
            id="apellidos"
            name="apellidos"
            autocomplete="family-name"
            required
        >

        <label for="correo">Correo electrónico:</label>
        <input
            type="email"
            id="correo"
            name="correo"
            autocomplete="email"
            required
        >

        <label for="telefono">Teléfono:</label>
        <input
            type="tel"
            id="telefono"
            name="telefono"
            autocomplete="tel"
            required
        >

        <label for="password">Contraseña:</label>
        <input
            type="password"
            id="password"
            name="password"
            minlength="8"
            autocomplete="new-password"
            required
        >

        <button type="button" onclick="mostrarPassword()">
            Mostrar contraseña
        </button>

        <button type="submit">
            Registrarme
        </button>

    </form>

    <?php if ($error !== ""): ?>

        <p><?php echo htmlspecialchars($error); ?></p>

    <?php endif; ?>

    <?php if ($mensaje !== ""): ?>

        <p><?php echo htmlspecialchars($mensaje); ?></p>

        <a href="login_cliente.php">Iniciar sesión</a>

    <?php endif; ?>

    <p>
        <a href="login_cliente.php">
            Volver al acceso de clientes
        </a>
    </p>

    <script>
        function mostrarPassword() {

            const campo = document.getElementById("password");

            const boton = document.querySelector(
                'button[onclick="mostrarPassword()"]'
            );

            if (campo.type === "password") {

                campo.type = "text";
                boton.textContent = "Ocultar contraseña";

            } else {

                campo.type = "password";
                boton.textContent = "Mostrar contraseña";

            }
        }
    </script>

</body>
</html>
