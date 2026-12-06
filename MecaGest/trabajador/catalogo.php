<?php
session_start();
require_once "../includes/conexion.php";

// Verificar que sea un trabajador
if (!isset($_SESSION["id"]) || $_SESSION["rol"] !== "trabajador") {
    header("Location: ../index.php");
    exit();
}

// Consultar artículos activos
$consulta = "SELECT * FROM catalogo
             WHERE estado = 'activo'
             ORDER BY categoria, nombre";

$resultado = mysqli_query($conexion, $consulta);

if (!$resultado) {
    die("Error al consultar el catálogo.");
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo - MecaGest</title>
    <link rel="stylesheet" href="../css/estilos.css?v=4">
</head>
<body>

    <main class="panel-principal">

        <header class="encabezado-panel">
            <h1>Catálogo de herramientas y refacciones</h1>
            <p>Consulta los artículos disponibles en el taller y sus existencias actuales.</p>
        </header>

        <section class="tarjeta">
            <h2>Artículos disponibles</h2>

            <?php if (mysqli_num_rows($resultado) > 0): ?>

                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th>Categoría</th>
                            <th>Cantidad disponible</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php while ($articulo = mysqli_fetch_assoc($resultado)): ?>
                            <tr>
                                <td><?php echo $articulo["id"]; ?></td>
                                <td><?php echo htmlspecialchars($articulo["nombre"]); ?></td>
                                <td><?php echo htmlspecialchars($articulo["descripcion"] ?? ""); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst($articulo["categoria"])); ?></td>
                                <td>
                                    <strong><?php echo $articulo["cantidad"]; ?></strong>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>

            <?php else: ?>

                <p class="mensaje">No hay artículos activos en el catálogo.</p>

            <?php endif; ?>
        </section>

        <p>
            <a href="dashboard.php">← Volver al panel principal</a>
        </p>

        <p>
            <a href="../cerrar_sesion.php">Cerrar sesión</a>
        </p>

    </main>

</body>
</html>
