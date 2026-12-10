<?php
require_once "../includes/funciones.php";
verificarRol("trabajador");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de trabajador - MecaGest</title>
    <link rel="stylesheet" href="../css/estilos.css?v=5">
</head>
<body>

    <main class="panel-principal">

        <header class="encabezado-panel">
            <h1>Panel de trabajador</h1>
            <p>Bienvenido, <?php echo htmlspecialchars($_SESSION["nombre"]); ?>.</p>
            <p>Desde aquí puedes consultar el catálogo y gestionar los préstamos, devoluciones e inventario.</p>
        </header>

        <section class="acceso-grid">

            <div class="tarjeta-acceso">
                <div class="icono-acceso">🔧</div>
                <h2>Catálogo</h2>
                <p>Consulta las herramientas y refacciones disponibles.</p>
                <a class="boton-acceso" href="catalogo.php">Ver catálogo</a>
            </div>

            <div class="tarjeta-acceso">
                <div class="icono-acceso">📦</div>
                <h2>Préstamos</h2>
                <p>Registra préstamos de herramientas y entregas de refacciones a clientes registrados.</p>
                <a class="boton-acceso" href="prestamos.php">Registrar operación</a>
            </div>

            <div class="tarjeta-acceso">
                <div class="icono-acceso">↩️</div>
                <h2>Devoluciones</h2>
                <p>Registra el regreso de herramientas y de refacciones defectuosas.</p>
                <a class="boton-acceso" href="devoluciones.php">Gestionar devoluciones</a>
            </div>

            <div class="tarjeta-acceso">
                <div class="icono-acceso">📋</div>
                <h2>Inventario</h2>
                <p>Consulta las existencias y los movimientos registrados.</p>
                <a class="boton-acceso" href="inventario.php">Consultar inventario</a>
            </div>

        </section>

        <p class="cerrar-panel">
            <a href="../cerrar_sesion.php">Cerrar sesión</a>
        </p>

    </main>

</body>
</html>
