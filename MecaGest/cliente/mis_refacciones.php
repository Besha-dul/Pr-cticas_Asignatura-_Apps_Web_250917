
<?php
session_start();
require_once "../includes/conexion.php";

// Verificar que haya iniciado sesión un cliente.
if (
    !isset($_SESSION["id"], $_SESSION["rol"]) ||
    $_SESSION["rol"] !== "cliente"
) {
    header("Location: ../login_cliente.php");
    exit();
}

$cliente_id = (int) $_SESSION["id"];

// Consultar únicamente las refacciones entregadas a este cliente.
$consulta = mysqli_prepare(
    $conexion,
    "SELECT
        p.id,
        p.cantidad,
        p.motivo,
        p.fecha_prestamo,
        p.fecha_devolucion,
        p.estado,
        c.nombre AS articulo,
        t.nombre AS trabajador_nombre,
        t.apellidos AS trabajador_apellidos
     FROM prestamos p
     INNER JOIN catalogo c
        ON c.id = p.catalogo_id
     INNER JOIN usuarios t
        ON t.id = p.trabajador_id
     WHERE p.cliente_id = ?
       AND p.tipo_operacion = 'entrega'
     ORDER BY p.fecha_prestamo DESC"
);

mysqli_stmt_bind_param($consulta, "i", $cliente_id);
mysqli_stmt_execute($consulta);

$refacciones = mysqli_stmt_get_result($consulta);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mis refacciones | MecaGest</title>

    <link rel="stylesheet" href="../css/estilos.css?v=8">
</head>

<body>

<main class="panel-principal">

    <header class="encabezado-panel">
        <span class="sobrelinea">MI CUENTA</span>
        <h1>Mis refacciones</h1>
        <p>
            Consulta las refacciones que se han registrado a tu nombre.
        </p>
    </header>

    <section class="tarjeta">

        <h2>Refacciones entregadas</h2>

        <p class="texto-ayuda">
            Aquí puedes consultar el nombre de cada refacción,
            la cantidad entregada y los detalles de la operación.
        </p>

        <?php if (mysqli_num_rows($refacciones) > 0): ?>

            <div class="lista-operaciones">

                <?php while ($refaccion = mysqli_fetch_assoc($refacciones)): ?>

                    <article class="operacion-card">

                        <div class="operacion-cabecera">

                            <div>
                                <span class="etiqueta-categoria">
                                    REFACCIÓN
                                </span>

                                <h3>
                                    <?php echo htmlspecialchars($refaccion["articulo"]); ?>
                                </h3>
                            </div>

                            <span class="estado estado-<?php echo htmlspecialchars($refaccion["estado"]); ?>">
                                <?php
                                echo htmlspecialchars(
                                    ucwords(str_replace("_", " ", $refaccion["estado"]))
                                );
                                ?>
                            </span>

                        </div>

                        <p>
                            <strong>Cantidad entregada:</strong>
                            <?php echo (int) $refaccion["cantidad"]; ?>
                        </p>

                        <p>
                            <strong>Motivo:</strong>
                            <?php echo htmlspecialchars($refaccion["motivo"]); ?>
                        </p>

                        <p>
                            <strong>Fecha de entrega:</strong>
                            <?php echo htmlspecialchars($refaccion["fecha_prestamo"]); ?>
                        </p>

                        <p>
                            <strong>Trabajador que registró:</strong>
                            <?php
                            echo htmlspecialchars(
                                trim(
                                    $refaccion["trabajador_nombre"] . " " .
                                    $refaccion["trabajador_apellidos"]
                                )
                            );
                            ?>
                        </p>

                        <?php if (!empty($refaccion["fecha_devolucion"])): ?>
                            <p>
                                <strong>Fecha de devolución por defecto:</strong>
                                <?php echo htmlspecialchars($refaccion["fecha_devolucion"]); ?>
                            </p>
                        <?php endif; ?>

                    </article>

                <?php endwhile; ?>

            </div>

        <?php else: ?>

            <div class="estado-vacio">
                <strong>Aún no tienes refacciones registradas.</strong>

                <p>
                    Cuando un trabajador registre una entrega de refacciones
                    a tu nombre, aparecerá aquí.
                </p>
            </div>

        <?php endif; ?>

    </section>

    <nav class="navegacion-pie">
        <a href="dashboard.php">← Volver a mi panel</a>

        <a class="enlace-salir" href="../cerrar_sesion.php">
            Cerrar sesión
        </a>
    </nav>

</main>

</body>
</html>
