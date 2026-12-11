
<?php
session_start();
require_once "../includes/conexion.php";

if (!isset($_SESSION["id"], $_SESSION["rol"]) || $_SESSION["rol"] !== "trabajador") {
    header("Location: ../login_trabajador.php");
    exit();
}

$trabajador_id = (int) $_SESSION["id"];
$mensaje = "";
$tipo_mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $operacion_id = filter_input(INPUT_POST, "operacion_id", FILTER_VALIDATE_INT);

    if (!$operacion_id) {
        $mensaje = "Selecciona una operación válida.";
        $tipo_mensaje = "error";
    } else {
        try {
            mysqli_begin_transaction($conexion);

            $consulta = mysqli_prepare(
                $conexion,
                "SELECT id, catalogo_id, tipo_operacion, cantidad, estado
                 FROM prestamos
                 WHERE id = ?
                 AND estado IN ('prestado', 'entregado')
                 FOR UPDATE"
            );

            mysqli_stmt_bind_param($consulta, "i", $operacion_id);
            mysqli_stmt_execute($consulta);

            $resultado = mysqli_stmt_get_result($consulta);
            $operacion = mysqli_fetch_assoc($resultado);

            mysqli_stmt_close($consulta);

            if (!$operacion) {
                throw new Exception("La operación no existe o ya fue cerrada.");
            }

            if (
                $operacion["tipo_operacion"] === "prestamo" &&
                $operacion["estado"] === "prestado"
            ) {
                $nuevo_estado = "devuelto";

            } elseif (
                $operacion["tipo_operacion"] === "entrega" &&
                $operacion["estado"] === "entregado"
            ) {
                $nuevo_estado = "devuelto_defectuoso";

            } else {
                throw new Exception("Esta operación no admite una devolución.");
            }

            $catalogo_id = (int) $operacion["catalogo_id"];
            $cantidad = (int) $operacion["cantidad"];

            // Regresar la cantidad al inventario.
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
            mysqli_stmt_close($actualizar_inventario);

            // Actualizar el estado de la operación.
            $actualizar_operacion = mysqli_prepare(
                $conexion,
                "UPDATE prestamos
                 SET estado = ?, fecha_devolucion = NOW()
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $actualizar_operacion,
                "si",
                $nuevo_estado,
                $operacion_id
            );

            mysqli_stmt_execute($actualizar_operacion);
            mysqli_stmt_close($actualizar_operacion);

            // Registrar el movimiento de devolución.
            $insertar_movimiento = mysqli_prepare(
                $conexion,
                "INSERT INTO movimientos
                 (prestamo_id, usuario_id, tipo, cantidad)
                 VALUES (?, ?, 'devolucion', ?)"
            );

            mysqli_stmt_bind_param(
                $insertar_movimiento,
                "iii",
                $operacion_id,
                $trabajador_id,
                $cantidad
            );

            mysqli_stmt_execute($insertar_movimiento);
            mysqli_stmt_close($insertar_movimiento);

            mysqli_commit($conexion);

            if ($operacion["tipo_operacion"] === "prestamo") {
                $mensaje = "Herramienta devuelta correctamente. El inventario se actualizó.";
            } else {
                $mensaje = "Refacción defectuosa registrada como devuelta. El inventario se actualizó.";
            }

            $tipo_mensaje = "exito";

        } catch (Throwable $error) {
            mysqli_rollback($conexion);
            error_log($error->getMessage());

            $mensaje = "No fue posible registrar la devolución. Inténtalo nuevamente.";
            $tipo_mensaje = "error";
        }
    }
}

/*
 * Consultar operaciones pendientes.
 *
 * COALESCE permite obtener:
 * - El cliente desde cliente_id cuando es una entrega.
 * - El trabajador desde receptor_id cuando es un préstamo.
 */
$consulta_pendientes = mysqli_prepare(
    $conexion,
    "SELECT
        p.id,
        p.tipo_operacion,
        p.estado,
        p.cantidad,
        p.motivo,
        p.fecha_prestamo,
        c.nombre AS articulo,
        u.nombre AS receptor_nombre,
        u.apellidos AS receptor_apellidos,
        u.rol AS receptor_rol,
        t.nombre AS trabajador_nombre,
        t.apellidos AS trabajador_apellidos

     FROM prestamos p

     INNER JOIN catalogo c
        ON c.id = p.catalogo_id

     LEFT JOIN usuarios u
        ON u.id = COALESCE(p.cliente_id, p.receptor_id)

     INNER JOIN usuarios t
        ON t.id = p.trabajador_id

     WHERE p.estado IN ('prestado', 'entregado')

     ORDER BY p.fecha_prestamo ASC"
);

mysqli_stmt_execute($consulta_pendientes);
$pendientes = mysqli_stmt_get_result($consulta_pendientes);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Devoluciones | MecaGest</title>

    <link rel="stylesheet" href="../css/estilos.css?v=6">
</head>

<body>

<main class="panel-principal">

    <header class="encabezado-panel">

        <span class="sobrelinea">CONTROL DE INVENTARIO</span>

        <h1>Devoluciones</h1>

        <p>
            Registra el regreso de herramientas y de refacciones
            que hayan resultado defectuosas.
        </p>

    </header>

    <?php if ($mensaje !== ""): ?>

        <div
            class="mensaje mensaje-<?php echo htmlspecialchars($tipo_mensaje); ?>"
            role="status"
        >
            <?php echo htmlspecialchars($mensaje); ?>
        </div>

    <?php endif; ?>


    <section class="tarjeta">

        <h2>Herramientas pendientes y refacciones entregadas</h2>

        <p class="texto-ayuda">
            Devuelve las herramientas al terminar de utilizarlas.
            Registra una devolución de refacción únicamente si el cliente
            informa que salió defectuosa; si no presenta defectos,
            no es necesario hacer nada más.
        </p>


        <?php if (mysqli_num_rows($pendientes) > 0): ?>

            <div class="lista-operaciones">

                <?php while ($op = mysqli_fetch_assoc($pendientes)): ?>

                    <article class="operacion-card">

                        <div class="operacion-cabecera">

                            <div>

                                <span class="etiqueta-categoria">
                                    <?php
                                    echo $op["tipo_operacion"] === "prestamo"
                                        ? "Herramienta"
                                        : "Refacción";
                                    ?>
                                </span>

                                <h3>
                                    <?php echo htmlspecialchars($op["articulo"]); ?>
                                </h3>

                            </div>

                            <span class="estado estado-<?php echo htmlspecialchars($op["estado"]); ?>">

                                <?php
                                echo $op["estado"] === "prestado"
                                    ? "Pendiente de devolución"
                                    : "Entregada al cliente";
                                ?>

                            </span>

                        </div>


                        <p>
                            <strong>Receptor:</strong>

                            <?php
                            echo htmlspecialchars(
                                trim(
                                    ($op["receptor_nombre"] ?? "") . " " .
                                    ($op["receptor_apellidos"] ?? "")
                                )
                            );
                            ?>

                            <?php if (!empty($op["receptor_rol"])): ?>
                                (<?php echo $op["receptor_rol"] === "trabajador" ? "Trabajador" : "Cliente"; ?>)
                            <?php endif; ?>
                        </p>


                        <p>
                            <strong>Registró:</strong>

                            <?php
                            echo htmlspecialchars(
                                trim(
                                    $op["trabajador_nombre"] . " " .
                                    $op["trabajador_apellidos"]
                                )
                            );
                            ?>
                        </p>


                        <p>
                            <strong>Cantidad:</strong>
                            <?php echo (int) $op["cantidad"]; ?>
                        </p>


                        <p>
                            <strong>Motivo:</strong>
                            <?php echo htmlspecialchars($op["motivo"]); ?>
                        </p>


                        <p>
                            <strong>Fecha:</strong>
                            <?php echo htmlspecialchars($op["fecha_prestamo"]); ?>
                        </p>


                        <form
                            method="POST"
                            action="devoluciones.php"
                            onsubmit="return confirm('¿Confirmas el registro de esta devolución?');"
                        >

                            <input
                                type="hidden"
                                name="operacion_id"
                                value="<?php echo (int) $op["id"]; ?>"
                            >

                            <button type="submit" class="boton">

                                <?php
                                echo $op["tipo_operacion"] === "prestamo"
                                    ? "Registrar devolución de herramienta"
                                    : "Registrar devolución por defecto";
                                ?>

                            </button>

                        </form>

                    </article>

                <?php endwhile; ?>

            </div>


        <?php else: ?>

            <div class="estado-vacio">

                <strong>¡Todo al día!</strong>

                <p>
                    No hay herramientas pendientes ni refacciones
                    entregadas pendientes de revisión.
                </p>

            </div>

        <?php endif; ?>

    </section>


    <nav class="navegacion-pie">

        <a href="dashboard.php">← Volver al panel</a>

        <a class="enlace-salir" href="../cerrar_sesion.php">
            Cerrar sesión
        </a>

    </nav>

</main>

</body>
</html>
