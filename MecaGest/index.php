
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MecaGest - Inicio</title>
    <link rel="stylesheet" href="css/estilos.css?v=3">
</head>
<body>

    <main class="inicio">

        <div class="encabezado-inicio">
            <h1>Bienvenido a MecaGest</h1>
            <p>Sistema de gestión para talleres mecánicos.</p>
            <p>Selecciona el tipo de acceso que te corresponde:</p>
        </div>

        <div class="acceso-grid">

            <section class="tarjeta-acceso">
                <div class="icono-acceso">👤</div>
                <h2>Clientes</h2>
                <p>Consulta el acceso destinado a los clientes.</p>
                <a class="boton-acceso" href="login_cliente.php">
                    Acceso de clientes
                </a>
            </section>

            <section class="tarjeta-acceso">
                <div class="icono-acceso">🔧</div>
                <h2>Trabajadores</h2>
                <p>Accede a las herramientas de trabajo e inventario.</p>
                <a class="boton-acceso" href="login_trabajador.php">
                    Acceso de trabajadores
                </a>
            </section>

            <section class="tarjeta-acceso">
                <div class="icono-acceso">⚙️</div>
                <h2>Administradores</h2>
                <p>Accede a la administración del sistema.</p>
                <a class="boton-acceso" href="login_administrador.php">
                    Acceso de administradores
                </a>
            </section>

        </div>

    </main>

</body>
</html>
