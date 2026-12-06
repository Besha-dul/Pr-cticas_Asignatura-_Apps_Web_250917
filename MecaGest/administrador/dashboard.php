
<?php
require_once "../includes/funciones.php";
verificarRol("administrador");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de administrador - MecaGest</title>
    <link rel="stylesheet" href="../css/estilos.css?v=4">
</head>
<body>

    <main class="panel-principal">

        <header class="encabezado-panel">
            <h1>Panel de administración</h1>
            <p>Bienvenido, <?php echo htmlspecialchars($_SESSION["nombre"]); ?>.</p>
            <p>Desde aquí puedes administrar los usuarios y el catálogo de MecaGest.</p>
        </header>

        <section class="acceso-grid">

            <div class="tarjeta-acceso">
                <div class="icono-acceso">👥</div>
                <h2>Gestionar usuarios</h2>
                <p>Registra trabajadores y administra las cuentas de los usuarios.</p>
                <a class="boton-acceso" href="usuarios.php">Administrar usuarios</a>
            </div>

            <div class="tarjeta-acceso">
                <div class="icono-acceso">🔧</div>
                <h2>Gestionar catálogo</h2>
                <p>Agrega, modifica y administra las herramientas y refacciones.</p>
                <a class="boton-acceso" href="catalogo.php">Administrar catálogo</a>
            </div>

        </section>

        <p class="cerrar-panel">
            <a href="../cerrar_sesion.php">Cerrar sesión</a>
        </p>

    </main>

</body>
</html>
