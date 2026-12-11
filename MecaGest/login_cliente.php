
<?php
session_start();
require_once "includes/conexion.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $correo = trim($_POST["correo"]);
    $password = $_POST["password"];

    $consulta = "SELECT * FROM usuarios WHERE correo = ? AND rol = 'cliente' LIMIT 1";
    $stmt = mysqli_prepare($conexion, $consulta);

    mysqli_stmt_bind_param($stmt, "s", $correo);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);
    $usuario = mysqli_fetch_assoc($resultado);

    if (!$usuario) {
        $error = "No existe una cuenta de cliente con ese correo.";
    } elseif ($usuario["estado"] !== "activo") {
        $error = "Tu cuenta está inactiva. Contacta al administrador.";
    } elseif (!password_verify($password, $usuario["password"])) {
        $error = "La contraseña es incorrecta.";
    } else {
        $_SESSION["id"] = $usuario["id"];
        $_SESSION["nombre"] = $usuario["nombre"];
        $_SESSION["rol"] = $usuario["rol"];

        header("Location: cliente/dashboard.php");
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

    <title>Acceso de clientes - MecaGest</title>

    <link rel="stylesheet" href="css/estilos.css?v=5">

    
</head>

<body>

    <main class="login-cliente-contenedor">

        <header class="login-cliente-encabezado">

            

            <h1>Acceso para clientes</h1>

            <p>Ingresa tus datos para acceder a MecaGest.</p>

        </header>

        <section class="login-cliente-tarjeta">

            <?php if ($error !== ""): ?>
                <div class="login-cliente-error" role="alert">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">

                <label for="correo">Correo electrónico</label>

                <input
                    type="email"
                    id="correo"
                    name="correo"
                    placeholder="ejemplo@correo.com"
                    autocomplete="email"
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

        <div class="login-cliente-registro">

            <p>¿Todavía no tienes cuenta?</p>

            <a href="registro.php">Crear una cuenta</a>

        </div>

        <div class="login-cliente-inicio">

            <a href="index.php">← Volver al inicio</a>

        </div>

    </main>

</body>
</html>
