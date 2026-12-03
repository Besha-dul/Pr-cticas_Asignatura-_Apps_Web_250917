
<?php
session_start();

$error = $_SESSION["error_login"] ?? "";
unset($_SESSION["error_login"]);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>MecaGest | Iniciar sesión</title>

    <link rel="stylesheet" href="css/styles.css">
</head>

<body class="auth-page">

    <div class="auth-brand">
        <h1>MECA<span>GEST</span></h1>
        <p>Gestión inteligente de talleres mecánicos</p>
    </div>

    <h2>Iniciar sesión</h2>

    <form action="validar.php" method="POST">

        <?php if (!empty($error)) { ?>
            <div class="login-error">
                <strong>¡No se pudo iniciar sesión!</strong>
                <p><?php echo htmlspecialchars($error); ?></p>
            </div>
        <?php } ?>

        <label>Correo electrónico:</label>
        <input
            type="email"
            name="email"
            placeholder="Ingresa tu correo"
            required
        >

        <label>Contraseña:</label>
        <input
            type="password"
            name="password"
            placeholder="Ingresa tu contraseña"
            required
        >

        <button type="submit">Entrar al sistema</button>

    </form>

    <p class="auth-footer">
        ¿No tienes cuenta?
        <a href="registro.php">Regístrate aquí</a>
    </p>

</body>
</html>
