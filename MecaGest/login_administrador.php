
<?php
session_start();
require_once "includes/conexion.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $usuario = trim($_POST["usuario"] ?? "");
    $password = $_POST["password"] ?? "";

    $consulta = "SELECT * FROM usuarios WHERE usuario = ? AND rol = 'administrador' LIMIT 1";
    $stmt = mysqli_prepare($conexion, $consulta);

    mysqli_stmt_bind_param($stmt, "s", $usuario);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);
    $administrador = mysqli_fetch_assoc($resultado);

    if (!$administrador) {
        $error = "No existe una cuenta de administrador con ese usuario.";
    } elseif ($administrador["estado"] !== "activo") {
        $error = "Esta cuenta de administrador está inactiva.";
    } elseif (!password_verify($password, $administrador["password"])) {
        $error = "La contraseña es incorrecta.";
    } else {
        $_SESSION["id"] = $administrador["id"];
        $_SESSION["nombre"] = $administrador["nombre"];
        $_SESSION["rol"] = $administrador["rol"];

        header("Location: administrador/dashboard.php");
        exit();
    }

    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Acceso de administradores - MecaGest</title>

    <link rel="stylesheet" href="css/estilos.css?v=5">
</head>

<body>

    <main class="login-cliente-contenedor">

        <header class="login-cliente-encabezado">

            <h1>Acceso para administradores</h1>

            <p>Ingresa tus datos para acceder a MecaGest.</p>

        </header>

        <section class="login-cliente-tarjeta">

            <?php if ($error !== ""): ?>
                <div class="login-cliente-error" role="alert">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">

                <label for="usuario">Nombre de usuario</label>

                <input
                    type="text"
                    id="usuario"
                    name="usuario"
                    placeholder="Ingresa tu nombre de usuario"
                    autocomplete="username"
                    required
                >

                <label for="password">Contraseña</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Ingresa tu contraseña"
                    autocomplete="current-password"
                    required
                >

                <button type="submit">Iniciar sesión</button>

            </form>

        </section>

        <div class="login-cliente-inicio">

            <a href="index.php">← Volver al inicio</a>

        </div>

    </main>

</body>
</html>
