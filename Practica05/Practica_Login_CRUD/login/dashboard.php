<?php
session_start();

if (!isset($_SESSION["id"])) {
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel principal</title>
</head>
<body>

    <h1>Bienvenido al sistema</h1>

    <h2>
        Hola, <?php echo htmlspecialchars($_SESSION["nombre"]); ?>
    </h2>

    <p>Has iniciado sesión correctamente.</p>

    <p>
        <a href="usuarios.php">Ver usuarios</a>
    </p>

    <p>
        <a href="logout.php">Cerrar sesión</a>
    </p>

</body>
</html>
