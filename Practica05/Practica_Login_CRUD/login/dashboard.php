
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>MecaGest | Panel principal</title>

    <link rel="stylesheet" href="css/styles.css">
</head>

<body class="dashboard-page">

    <div class="dashboard-content">

        <div class="dashboard-header">
            <h1>MECA<span>GEST</span></h1>
            <p>Sistema de gestión de taller mecánico</p>
        </div>

        <div class="welcome-card">

            <h2>
                ¡Bienvenido al sistema!
            </h2>

            <p>
                Hola,
                <strong>
                    <?php echo htmlspecialchars($_SESSION["nombre"]); ?>
                </strong>
            </p>

            <p>
                Has iniciado sesión correctamente.
                Bienvenido al panel administrativo de MecaGest.
            </p>

        </div>

        <h2>Panel de administración</h2>

        <div class="dashboard-menu">

            <a href="usuarios.php">
                Gestión de usuarios
            </a>

            <a href="logout.php">
                Cerrar sesión
            </a>

        </div>

    </div>

</body>
</html>
