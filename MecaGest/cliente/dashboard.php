<?php
session_start();

if (!isset($_SESSION["id"]) || $_SESSION["rol"] !== "cliente") {
    header("Location: ../login_cliente.php");
    exit();
}

$nombre = $_SESSION["nombre"];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de cliente - MecaGest</title>
    <link rel="stylesheet" href="../css/estilos.css?v=5">
</head>
<body>

    <main class="panel-principal tarjeta">
    <header class="encabezado-panel">
        <span class="sobrelinea">ÁREA DE CLIENTES</span>
        <h1>¡Bienvenido a MecaGest!</h1>

    </header>
    <h2>Hola, <?php echo htmlspecialchars($nombre); ?></h2>

    <p>Has iniciado sesión correctamente como cliente.</p>

    <p>
        MecaGest es un sistema de gestión para talleres mecánicos,
        diseñado para administrar herramientas, refacciones e inventario.
    </p>

    <a class="enlace-salir" href="../cerrar_sesion.php">Cerrar sesión</a>
    </main>
</body>
</html>
