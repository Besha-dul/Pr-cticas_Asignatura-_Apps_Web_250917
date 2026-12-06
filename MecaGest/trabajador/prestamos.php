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
$tipo_mensaje = "";

// Registrar un préstamo
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $receptor_id = (int) ($_POST["receptor_id"] ?? 0);
    $catalogo_id = (int) ($_POST["catalogo_id"] ?? 0);
    $cantidad = (int) ($_POST["cantidad"] ?? 0);
    $motivo = trim($_POST["motivo"] ?? "");

    if (
        $receptor_id <= 0 ||
        $catalogo_id <= 0 ||
        $cantidad <= 0 ||
        $motivo === ""
    ) {
        $mensaje = "Completa todos los campos correctamente.";
        $tipo_mensaje = "error";
    } elseif ($receptor_id === $trabajador_id) {
        $mensaje = "No puedes prestarte artículos a ti mismo.";
        $tipo_mensaje = "error";
    } else {

        // Comprobar que el receptor sea un trabajador activo
        $consulta_receptor = mysqli_prepare(
            $conexion,
            "SELECT id FROM usuarios
             WHERE id = ? AND rol = 'trabajador' AND estado = 'activo'"
        );

        mysqli_stmt_bind_param($consulta_receptor, "i", $receptor_id);
        mysqli_stmt_execute($consulta_receptor);
        $resultado_receptor = mysqli_stmt_get_result($consulta_receptor);

        if (mysqli_num_rows($resultado_receptor) === 0) {

            $mensaje = "El trabajador seleccionado no existe o está inactivo.";
            $tipo_mensaje = "error";

        } else {

            try {
                mysqli_begin_transaction($conexion);

                // Consultar y bloquear temporalmente el artículo
                $consulta_articulo = mysqli_prepare(
                    $conexion,
                    "SELECT cantidad FROM catalogo
                     WHERE id = ? AND estado = 'activo'
                     FOR UPDATE"
                );

                mysqli_stmt_bind_param($consulta_articulo, "i", $catalogo_id);
                mysqli_stmt_execute($consulta_articulo);

                $resultado_articulo = mysqli_stmt_get_result($consulta_articulo);
                $articulo = mysqli_fetch_assoc($resultado_articulo);

                if (!$articulo) {
                    throw new Exception("El artículo no existe o está inactivo.");
                }

                if ($cantidad > (int) $articulo["cantidad"]) {
                    throw new Exception(
                        "No hay suficientes unidades disponibles en el inventario."
                    );
                }

                // Guardar el préstamo
                $insertar_prestamo = mysqli_prepare(
                    $conexion,
                    "INSERT INTO prestamos
                    (trabajador_id, receptor_id, catalogo_id, cantidad, motivo, estado)
                    VALUES (?, ?, ?, ?, ?, 'prestado')"
                );

                mysqli_stmt_bind_param(
                    $insertar_prestamo,
                    "iiiis",
                    $trabajador_id,
                    $receptor_id,
                    $catalogo_id,
                    $cantidad,
                    $motivo
                );

                mysqli_stmt_execute($insertar_prestamo);

                $prestamo_id = mysqli_insert_id($conexion);

                // Descontar unidades del inventario
                $actualizar_inventario = mysqli_prepare(
                    $conexion,
                    "UPDATE catalogo
                     SET cantidad = cantidad - ?
                     WHERE id = ?"
                );

                mysqli_stmt_bind_param(
                    $actualizar_inventario,
                    "ii",
                    $cantidad,
                    $catalogo_id
                );

                mysqli_stmt_execute($actualizar_inventario);

                // Registrar el movimiento realizado
                $insertar_movimiento = mysqli_prepare(
                    $conexion,
                    "INSERT INTO movimientos
                    (prestamo_id, usuario_id, tipo, cantidad)
                    VALUES (?, ?, 'prestamo', ?)"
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

                $mensaje = "¡Préstamo registrado correctamente!";
                $tipo_mensaje = "exito";

            } catch (Throwable $error) {

                mysqli_rollback($conexion);

                $mensaje = $error->getMessage();
                $tipo_mensaje = "error";
            }
        }

        mysqli_stmt_close($consulta_receptor);
    }
}

// Obtener trabajadores activos, excepto el que inició sesión
$consulta_trabajadores = mysqli_prepare(
    $conexion,
    "SELECT id, nombre, apellidos
     FROM usuarios
     WHERE rol = 'trabajador'
     AND estado = 'activo'
     AND id != ?
     ORDER BY nombre ASC"
);

mysqli_stmt_bind_param($consulta_trabajadores, "i", $trabajador_id);
mysqli_stmt_execute($consulta_trabajadores);
$trabajadores = mysqli_stmt_get_result($consulta_trabajadores);

// Obtener artículos activos con existencias
$consulta_catalogo = mysqli_query(
    $conexion,
    "SELECT id, nombre, categoria, cantidad
     FROM catalogo
     WHERE estado = 'activo' AND cantidad > 0
     ORDER BY nombre ASC"
);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar préstamo - MecaGest</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>

<body>

    <h1>Registrar préstamo</h1>

    <p>
        Desde aquí puedes prestar herramientas y refacciones
        a otros trabajadores registrados en MecaGest.
    </p>

    <?php if ($mensaje !== ""): ?>
        <p>
            <?php echo htmlspecialchars($mensaje); ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="prestamos.php">

        <label for="receptor_id">Trabajador que recibe:</label>
        <select name="receptor_id" id="receptor_id" required>
            <option value="">Selecciona un trabajador</option>

            <?php while ($trabajador = mysqli_fetch_assoc($trabajadores)): ?>
                <option value="<?php echo $trabajador["id"]; ?>">
                    <?php
                    echo htmlspecialchars(
                        $trabajador["nombre"] . " " . $trabajador["apellidos"]
                    );
                    ?>
                </option>
            <?php endwhile; ?>
        </select>

        <br><br>

        <label for="catalogo_id">Herramienta o refacción:</label>
        <select name="catalogo_id" id="catalogo_id" required>
            <option value="">Selecciona un artículo</option>

            <?php while ($articulo = mysqli_fetch_assoc($consulta_catalogo)): ?>
                <option value="<?php echo $articulo["id"]; ?>">
                    <?php
                    echo htmlspecialchars(
                        $articulo["nombre"] .
                        " (" . $articulo["categoria"] .
                        " - Disponibles: " . $articulo["cantidad"] . ")"
                    );
                    ?>
                </option>
            <?php endwhile; ?>
        </select>

        <br><br>

        <label for="cantidad">Cantidad:</label>
        <input
            type="number"
            name="cantidad"
            id="cantidad"
            min="1"
            required
        >

        <br><br>

        <label for="motivo">Motivo del préstamo:</label>
        <textarea
            name="motivo"
            id="motivo"
            required
        ></textarea>

        <br><br>

        <button type="submit">Registrar préstamo</button>

    </form>

    <p>
        <a href="dashboard.php">Volver al panel de trabajador</a>
    </p>

    <p>
        <a href="../cerrar_sesion.php">Cerrar sesión</a>
    </p>

</body>
</html>
