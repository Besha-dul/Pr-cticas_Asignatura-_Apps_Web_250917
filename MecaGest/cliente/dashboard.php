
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

    <link rel="stylesheet" href="../css/estilos.css?v=8">
</head>

<body>

    <main class="panel-principal tarjeta cliente-panel">

        <!-- Encabezado -->
        <header class="encabezado-panel cliente-encabezado">

            <span class="sobrelinea">ÁREA DE CLIENTES</span>

            <h1>¡Bienvenido a MecaGest!</h1>

            <p>Tu espacio en el sistema MecaGest.</p>

        </header>

        <!-- Bienvenida -->
        <section class="cliente-bienvenida">

            <h2>Hola, <?php echo htmlspecialchars($nombre); ?> 👋</h2>

            <p>
                Has iniciado sesión correctamente como cliente.
            </p>

        </section>

        <!-- Mi cuenta -->
        <section class="cliente-secciones">

            <h2>Mi cuenta</h2>

            <div class="cliente-grid">

                <!-- Perfil -->
                <a href="perfil.php" class="cliente-opcion">

                    <div class="cliente-icono">👤</div>

                    <h3>Mi perfil</h3>

                    <p>
                        Consulta tus datos personales,
                        correo electrónico y teléfono.
                    </p>

                    <span>Consultar perfil →</span>

                </a>


<a href="mis_refacciones.php" class="cliente-opcion">
    <div class="cliente-icono">📦</div>

    <h3>Mis refacciones</h3>

    <p>
        Consulta las refacciones que se han entregado a tu nombre,
        sus cantidades y fechas.
    </p>

    <span>Consultar refacciones →</span>
</a>



            </div>

        </section>

        <!-- Información -->
        <section class="cliente-informacion">

            <h3>Sobre MecaGest</h3>

            <p>
                MecaGest es un sistema de gestión para talleres mecánicos,
                diseñado para administrar herramientas, refacciones e inventario.
            </p>

        </section>

        <!-- Cerrar sesión -->
        <footer class="cliente-pie">

            <a class="enlace-salir" href="../cerrar_sesion.php">
                Cerrar sesión
            </a>

        </footer>

    </main>

</body>
</html>
