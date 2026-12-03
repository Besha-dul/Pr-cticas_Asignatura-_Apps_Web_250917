
<?php
session_start();

$error = $_SESSION["error_registro"] ?? "";
$exito = $_SESSION["exito_registro"] ?? "";

unset($_SESSION["error_registro"]);
unset($_SESSION["exito_registro"]);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>MecaGest | Registro</title>

    <link rel="stylesheet" href="css/styles.css">
</head>

<body class="auth-page">

    <div class="auth-brand">
        <h1>MECA<span>GEST</span></h1>
        <p>Gestión inteligente de talleres mecánicos</p>
    </div>

    <h2>Registrar usuario</h2>

    <form action="guardar_usuario.php" method="POST">

        <?php if (!empty($error)) { ?>
            <div class="register-error">
                <strong>¡No se pudo completar el registro!</strong>
                <p><?php echo htmlspecialchars($error); ?></p>
            </div>
        <?php } ?>

        <?php if (!empty($exito)) { ?>
            <div class="register-success">
                <strong>¡Registro exitoso!</strong>
                <p><?php echo htmlspecialchars($exito); ?></p>
            </div>
        <?php } ?>

        <label>Nombre completo:</label>
        <input
            type="text"
            name="nombre"
            placeholder="Ingresa tu nombre completo"
            required
        >

        <label>Correo electrónico:</label>
        <input
            type="email"
            name="email"
            placeholder="correo@ejemplo.com"
            required
        >

        <label>Contraseña:</label>
        <input
            type="password"
            name="password"
            placeholder="Crea una contraseña"
            required
        >

        <label>Confirmar contraseña:</label>
        <input
            type="password"
            name="confirmar"
            placeholder="Confirma tu contraseña"
            required
        >

        <button type="submit">Crear cuenta</button>

    </form>

    <p class="auth-footer">
        ¿Ya tienes una cuenta?
        <a href="index.php">Iniciar sesión</a>
    </p>

</body>
</html>
