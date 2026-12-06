<?php
session_start();

require_once "../includes/conexion.php";

// Verificar que haya iniciado sesión un trabajador
if (
    !isset($_SESSION["id"]) ||
    !isset($_SESSION["rol"]) ||
    $_SESSION["rol"] !== "trabajador"
) {
    header("Location: ../index.php");
    exit();
}

// Consultar el inventario
$consulta_inventario = mysqli_query(
    $conexion,
    "SELECT id, nombre, descripcion, categoria, cantidad, estado
     FROM catalogo
     ORDER BY nombre ASC"
);

// Consultar los movimientos recientes
$consulta_movimientos = mysqli_query(
    $conexion,
    "SELECT
        m.tipo,
        m.cantidad,
        m.fecha_movimiento,
        c.nombre AS articulo,
        u.nombre AS trabajador_nombre,
        u.apellidos AS trabajador_apellidos
     FROM movimientos m
     INNER JOIN prestamos p ON m.prestamo_id = p.id
     INNER JOIN catalogo c ON p.catalogo_id = c.id
     INNER JOIN usuarios u ON m.usuario_id = u.id
     ORDER BY m.fecha_movimiento DESC
     LIMIT 20"
);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario - MecaGest</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>

<body>

    <h1>Inventario de MecaGest</h1>

    <p>
        Consulta las herramientas y refacciones disponibles
        en el inventario del taller.
    </p>

    <h2>Existencias actuales</h2>

    <table border="1" cellpadding="8">

        <thead>
            <tr>
                <th>Artículo</th>
                <th>Descripción</th>
                <th>Categoría</th>
                <th>Cantidad disponible</th>
                <th>Estado</th>
            </tr>
        </thead>

        <tbody>

            <?php if (mysqli_num_rows($consulta_inventario) > 0): ?>

                <?php while ($articulo = mysqli_fetch_assoc($consulta_inventario)): ?>

                    <tr>
                        <td>
                            <?php echo htmlspecialchars($articulo["nombre"]); ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                $articulo["descripcion"] ?? ""
                            );
                            ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($articulo["categoria"]); ?>
                        </td>

                        <td>
                            <?php echo (int) $articulo["cantidad"]; ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($articulo["estado"]); ?>
                        </td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5">
                        Todavía no hay artículos registrados.
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

    <h2>Movimientos recientes</h2>

    <p>
        Aquí puedes consultar los últimos préstamos y devoluciones
        registrados en el sistema.
    </p>

    <table border="1" cellpadding="8">

        <thead>
            <tr>
                <th>Artículo</th>
                <th>Movimiento</th>
                <th>Cantidad</th>
                <th>Trabajador que realizó el movimiento</th>
                <th>Fecha</th>
            </tr>
        </thead>

        <tbody>

            <?php if (mysqli_num_rows($consulta_movimientos) > 0): ?>

                <?php while ($movimiento = mysqli_fetch_assoc($consulta_movimientos)): ?>

                    <tr>
                        <td>
                            <?php echo htmlspecialchars($movimiento["articulo"]); ?>
                        </td>

                        <td>
                            <?php
                            echo $movimiento["tipo"] === "prestamo"
                                ? "Préstamo"
                                : "Devolución";
                            ?>
                        </td>

                        <td>
                            <?php echo (int) $movimiento["cantidad"]; ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                $movimiento["trabajador_nombre"] . " " .
                                $movimiento["trabajador_apellidos"]
                            );
                            ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($movimiento["fecha_movimiento"]); ?>
                        </td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5">
                        Todavía no hay movimientos registrados.
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

    <p>
        <a href="dashboard.php">Volver al panel de trabajador</a>
    </p>

    <p>
        <a href="../cerrar_sesion.php">Cerrar sesión</a>
    </p>

</body>
</html>
