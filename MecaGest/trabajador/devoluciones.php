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

$trabajador_id = (int) $_SESSION["id"];
$mensaje = "";

// Registrar una devolución
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $prestamo_id = (int) ($_POST["prestamo_id"] ?? 0);

    if ($prestamo_id <= 0) {
        $mensaje = "Selecciona un préstamo válido.";
    } else {

        try {
            mysqli_begin_transaction($conexion);

            // Comprobar que el préstamo pertenece al trabajador que devuelve
            $consulta = mysqli_prepare(
                $conexion,
                "SELECT id, catalogo_id, trabajador_id, cantidad
                 FROM prestamos
                 WHERE id = ?
                 AND receptor_id = ?
                 AND estado = 'prestado'
                 FOR UPDATE"
            );

            mysqli_stmt_bind_param(
                $consulta,
                "ii",
                $prestamo_id,
                $trabajador_id
            );

            mysqli_stmt_execute($consulta);
            $resultado = mysqli_stmt_get_result($consulta);
            $prestamo = mysqli_fetch_assoc($resultado);

            if (!$prestamo) {
                throw new Exception(
                    "El préstamo no existe, ya fue devuelto o no te corresponde."
                );
            }

            $catalogo_id = (int) $prestamo["catalogo_id"];
            $cantidad = (int) $prestamo["cantidad"];

            // Devolver las unidades al inventario
            $actualizar_inventario = mysqli_prepare(
                $conexion,
                "UPDATE catalogo
                 SET cantidad = cantidad + ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $actualizar_inventario,
                "ii",
                $cantidad,
                $catalogo_id
            );

            mysqli_stmt_execute($actualizar_inventario);

            // Marcar el préstamo como devuelto
            $actualizar_prestamo = mysqli_prepare(
                $conexion,
                "UPDATE prestamos
                 SET estado = 'devuelto',
                     fecha_devolucion = NOW()
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $actualizar_prestamo,
                "i",
                $prestamo_id
            );

            mysqli_stmt_execute($actualizar_prestamo);

            // Registrar quién realizó la devolución
            $insertar_movimiento = mysqli_prepare(
                $conexion,
                "INSERT INTO movimientos
                 (prestamo_id, usuario_id, tipo, cantidad)
                 VALUES (?, ?, 'devolucion', ?)"
            );

            mysqli_stmt_bind_param(
                $insertar_movimiento,
                "iii",
                $prestamo_id,
                $trabajador_id,
                $cantidad
            );

            mysqli_stmt_execute($insertar_movimiento);

            mysqli_commit($conexion);

            $mensaje = "¡Devolución registrada correctamente! El inventario se ha actualizado.";

        } catch (Throwable $error) {

            mysqli_rollback($conexion);

            $mensaje = $error->getMessage();
        }
    }
}

// Consultar préstamos pendientes que debe devolver este trabajador
$consulta_prestamos = mysqli_prepare(
    $conexion,
    "SELECT
        p.id,
        p.cantidad,
        p.motivo,
        p.fecha_prestamo,
        c.nombre AS articulo,
        c.categoria,
        u.nombre AS prestador_nombre,
        u.apellidos AS prestador_apellidos
     FROM prestamos p
     INNER JOIN catalogo c ON p.catalogo_id = c.id
     INNER JOIN usuarios u ON p.trabajador_id = u.id
     WHERE p.receptor_id = ?
     AND p.estado = 'prestado'
     ORDER BY p.fecha_prestamo DESC"
);

mysqli_stmt_bind_param($consulta_prestamos, "i", $trabajador_id);
mysqli_stmt_execute($consulta_prestamos);

$prestamos = mysqli_stmt_get_result($consulta_prestamos);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Devoluciones - MecaGest</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>

<body>

    <h1>Devolución de herramientas y refacciones</h1>

    <p>
        Aquí aparecen los artículos que otros trabajadores te han prestado
        y que todavía tienes pendientes de devolver.
    </p>

    <?php if ($mensaje !== ""): ?>
        <p>
            <?php echo htmlspecialchars($mensaje); ?>
        </p>
    <?php endif; ?>

    <h2>Préstamos pendientes</h2>

    <?php if (mysqli_num_rows($prestamos) > 0): ?>

        <?php while ($prestamo = mysqli_fetch_assoc($prestamos)): ?>

            <div>

                <h3>
                    <?php echo htmlspecialchars($prestamo["articulo"]); ?>
                </h3>

                <p>
                    <strong>Categoría:</strong>
                    <?php echo htmlspecialchars($prestamo["categoria"]); ?>
                </p>

                <p>
                    <strong>Te lo prestó:</strong>
                    <?php
                    echo htmlspecialchars(
                        $prestamo["prestador_nombre"] . " " .
                        $prestamo["prestador_apellidos"]
                    );
                    ?>
                </p>

                <p>
                    <strong>Cantidad pendiente:</strong>
                    <?php echo (int) $prestamo["cantidad"]; ?>
                </p>

                <p>
                    <strong>Motivo:</strong>
                    <?php echo htmlspecialchars($prestamo["motivo"]); ?>
                </p>

                <p>
                    <strong>Fecha del préstamo:</strong>
                    <?php echo htmlspecialchars($prestamo["fecha_prestamo"]); ?>
                </p>

                <form method="POST" action="devoluciones.php">

                    <input
                        type="hidden"
                        name="prestamo_id"
                        value="<?php echo (int) $prestamo["id"]; ?>"
                    >

                    <button type="submit">
                        Registrar devolución completa
                    </button>

                </form>

            </div>

            <hr>

        <?php endwhile; ?>

    <?php else: ?>

        <p>No tienes préstamos pendientes de devolución.</p>

    <?php endif; ?>

    <p>
        <a href="dashboard.php">Volver al panel de trabajador</a>
    </p>

    <p>
        <a href="../cerrar_sesion.php">Cerrar sesión</a>
    </p>

</body>
</html>
