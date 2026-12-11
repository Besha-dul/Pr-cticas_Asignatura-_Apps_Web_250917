
<?php
session_start();

require_once "../includes/conexion.php";

// Verificar que haya iniciado sesión un administrador
if (
    !isset($_SESSION["id"]) ||
    !isset($_SESSION["rol"]) ||
    $_SESSION["rol"] !== "administrador"
) {
    header("Location: ../index.php");
    exit();
}

$mensaje = "";
$tipo_mensaje = "";

// Registrar o editar un artículo
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $accion = $_POST["accion"] ?? "";

    // AGREGAR ARTÍCULO
    if ($accion === "agregar") {

        $nombre = trim($_POST["nombre"] ?? "");
        $descripcion = trim($_POST["descripcion"] ?? "");
        $categoria = $_POST["categoria"] ?? "";
        $cantidad = filter_var($_POST["cantidad"] ?? null, FILTER_VALIDATE_INT);

        $longitud_nombre = mb_strlen($nombre, "UTF-8");
        $longitud_descripcion = mb_strlen($descripcion, "UTF-8");

        if (
            $nombre === "" ||
            $longitud_nombre > 100 ||
            $longitud_descripcion > 500 ||
            !in_array($categoria, ["herramienta", "refaccion"], true) ||
            $cantidad === false ||
            $cantidad < 0
        ) {
            $mensaje = "Verifica los datos. El nombre admite hasta 100 caracteres y la descripción hasta 500.";
            $tipo_mensaje = "error";

        } else {

            $consulta = mysqli_prepare(
                $conexion,
                "INSERT INTO catalogo
                (nombre, descripcion, categoria, cantidad, estado)
                VALUES (?, ?, ?, ?, 'activo')"
            );

            mysqli_stmt_bind_param(
                $consulta,
                "sssi",
                $nombre,
                $descripcion,
                $categoria,
                $cantidad
            );

            if (mysqli_stmt_execute($consulta)) {
                $mensaje = "Artículo registrado correctamente.";
                $tipo_mensaje = "exito";
            } else {
                $mensaje = "No se pudo registrar el artículo.";
                $tipo_mensaje = "error";
            }

            mysqli_stmt_close($consulta);
        }
    }

    // EDITAR ARTÍCULO
    elseif ($accion === "editar") {

        $id = (int) ($_POST["id"] ?? 0);
        $nombre = trim($_POST["nombre"] ?? "");
        $descripcion = trim($_POST["descripcion"] ?? "");
        $categoria = $_POST["categoria"] ?? "";
        $cantidad = filter_var($_POST["cantidad"] ?? null, FILTER_VALIDATE_INT);

        $longitud_nombre = mb_strlen($nombre, "UTF-8");
        $longitud_descripcion = mb_strlen($descripcion, "UTF-8");

        if (
            $id <= 0 ||
            $nombre === "" ||
            $longitud_nombre > 100 ||
            $longitud_descripcion > 500 ||
            !in_array($categoria, ["herramienta", "refaccion"], true) ||
            $cantidad === false ||
            $cantidad < 0
        ) {
            $mensaje = "Verifica los datos. El nombre admite hasta 100 caracteres y la descripción hasta 500.";
            $tipo_mensaje = "error";

        } else {

            $consulta = mysqli_prepare(
                $conexion,
                "UPDATE catalogo
                 SET nombre = ?,
                     descripcion = ?,
                     categoria = ?,
                     cantidad = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $consulta,
                "sssii",
                $nombre,
                $descripcion,
                $categoria,
                $cantidad,
                $id
            );

            if (mysqli_stmt_execute($consulta)) {
                $mensaje = "Artículo actualizado correctamente.";
                $tipo_mensaje = "exito";
            } else {
                $mensaje = "No se pudo actualizar el artículo.";
                $tipo_mensaje = "error";
            }

            mysqli_stmt_close($consulta);
        }
    }

    // ACTIVAR O DESACTIVAR ARTÍCULO
    elseif ($accion === "cambiar_estado") {

        $id = (int) ($_POST["id"] ?? 0);

        $consulta = mysqli_prepare(
            $conexion,
            "UPDATE catalogo
             SET estado = CASE
                WHEN estado = 'activo' THEN 'inactivo'
                ELSE 'activo'
             END
             WHERE id = ?"
        );

        mysqli_stmt_bind_param($consulta, "i", $id);

        if ($id > 0 && mysqli_stmt_execute($consulta)) {
            $mensaje = "Estado del artículo actualizado.";
            $tipo_mensaje = "exito";
        } else {
            $mensaje = "No se pudo cambiar el estado del artículo.";
            $tipo_mensaje = "error";
        }

        mysqli_stmt_close($consulta);
    }
}

// Consultar artículo que se desea editar
$articulo_editar = null;

if (isset($_GET["editar"])) {

    $id_editar = (int) $_GET["editar"];

    $consulta_editar = mysqli_prepare(
        $conexion,
        "SELECT * FROM catalogo WHERE id = ?"
    );

    mysqli_stmt_bind_param($consulta_editar, "i", $id_editar);
    mysqli_stmt_execute($consulta_editar);

    $resultado_editar = mysqli_stmt_get_result($consulta_editar);
    $articulo_editar = mysqli_fetch_assoc($resultado_editar);

    mysqli_stmt_close($consulta_editar);
}

// Consultar todos los artículos
$consulta_catalogo = mysqli_query(
    $conexion,
    "SELECT * FROM catalogo ORDER BY id DESC"
);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administrar catálogo - MecaGest</title>

    <link rel="stylesheet" href="../css/estilos.css?v=6">
</head>

<body>

    <main class="panel-principal">

        <header class="encabezado-panel">
            <h1>Administración del catálogo</h1>
            <p>Gestiona las herramientas y refacciones del taller.</p>
            <p>Desde aquí puedes registrar, editar, activar y desactivar artículos.</p>
        </header>

        <?php if ($mensaje !== ""): ?>
            <div class="mensaje <?php echo $tipo_mensaje === "exito" ? "mensaje-exito" : "mensaje-error"; ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <section class="tarjeta">

            <?php if ($articulo_editar): ?>

                <h2>Editar artículo</h2>
                <p>Modifica la información del artículo seleccionado.</p>

                <form method="POST" action="catalogo.php">

                    <input type="hidden" name="accion" value="editar">

                    <input
                        type="hidden"
                        name="id"
                        value="<?php echo (int) $articulo_editar["id"]; ?>"
                    >

                    <label for="nombre">Nombre del artículo:</label>
                    <input
                        type="text"
                        name="nombre"
                        id="nombre"
                        maxlength="100"
                        value="<?php echo htmlspecialchars($articulo_editar["nombre"]); ?>"
                        required
                    >

                    <label for="descripcion">Descripción:</label>
                    <textarea
                        name="descripcion"
                        id="descripcion"
                        maxlength="500"
                    ><?php echo htmlspecialchars($articulo_editar["descripcion"] ?? ""); ?></textarea>

                    <small class="contador-descripcion">
                        <span id="contadorDescripcion">0</span> / 500 caracteres
                    </small>

                    <label for="categoria">Categoría:</label>
                    <select name="categoria" id="categoria" required>
                        <option value="herramienta" <?php echo $articulo_editar["categoria"] === "herramienta" ? "selected" : ""; ?>>
                            Herramienta
                        </option>
                        <option value="refaccion" <?php echo $articulo_editar["categoria"] === "refaccion" ? "selected" : ""; ?>>
                            Refacción
                        </option>
                    </select>

                    <label for="cantidad">Cantidad disponible:</label>
                    <input
                        type="number"
                        name="cantidad"
                        id="cantidad"
                        min="0"
                        value="<?php echo (int) $articulo_editar["cantidad"]; ?>"
                        required
                    >

                    <button type="submit">Guardar cambios</button>
                    <a href="catalogo.php">Cancelar</a>

                </form>

            <?php else: ?>

                <h2>Registrar nuevo artículo</h2>
                <p>Completa los siguientes datos para agregar un artículo al catálogo.</p>

                <form method="POST" action="catalogo.php">

                    <input type="hidden" name="accion" value="agregar">

                    <label for="nombre">Nombre del artículo:</label>
                    <input
                        type="text"
                        name="nombre"
                        id="nombre"
                        maxlength="100"
                        placeholder="Ej. Llave inglesa"
                        required
                    >

                    <label for="descripcion">Descripción:</label>
                    <textarea
                        name="descripcion"
                        id="descripcion"
                        maxlength="500"
                        placeholder="Describe brevemente el artículo..."
                    ></textarea>

                    <small class="contador-descripcion">
                        <span id="contadorDescripcion">0</span> / 500 caracteres
                    </small>

                    <label for="categoria">Categoría:</label>
                    <select name="categoria" id="categoria" required>
                        <option value="">Selecciona una categoría</option>
                        <option value="herramienta">Herramienta</option>
                        <option value="refaccion">Refacción</option>
                    </select>

                    <label for="cantidad">Cantidad:</label>
                    <input
                        type="number"
                        name="cantidad"
                        id="cantidad"
                        min="0"
                        placeholder="Ej. 10"
                        required
                    >

                    <button type="submit">Registrar artículo</button>

                </form>

            <?php endif; ?>

        </section>

        <section class="tarjeta">

            <h2>Artículos registrados</h2>
            <p>Consulta y administra los artículos almacenados en el sistema.</p>

            <table>

                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        <th>Categoría</th>
                        <th>Cantidad</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($consulta_catalogo) > 0): ?>

                        <?php while ($articulo = mysqli_fetch_assoc($consulta_catalogo)): ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($articulo["nombre"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($articulo["descripcion"] ?? ""); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars(ucfirst($articulo["categoria"])); ?>
                                </td>

                                <td>
                                    <?php echo (int) $articulo["cantidad"]; ?>
                                </td>

                                <td>
                                    <?php if ($articulo["estado"] === "activo"): ?>
                                        <span class="estado-activo">Activo</span>
                                    <?php else: ?>
                                        <span class="estado-inactivo">Inactivo</span>
                                    <?php endif; ?>
                                </td>

                                <td>

                                    <a href="catalogo.php?editar=<?php echo (int) $articulo["id"]; ?>">
                                        Editar
                                    </a>

                                    <form method="POST" action="catalogo.php" style="display:inline;">

                                        <input type="hidden" name="accion" value="cambiar_estado">

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?php echo (int) $articulo["id"]; ?>"
                                        >

                                        <button type="submit">
                                            <?php echo $articulo["estado"] === "activo" ? "Desactivar" : "Activar"; ?>
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6">Todavía no hay artículos registrados.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>

        <p>
            <a href="dashboard.php">← Volver al panel de administrador</a>
        </p>

        <p>
            <a href="../cerrar_sesion.php">Cerrar sesión</a>
        </p>

    </main>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const descripcion = document.getElementById("descripcion");
            const contador = document.getElementById("contadorDescripcion");

            if (descripcion && contador) {

                function actualizarContador() {
                    contador.textContent = Array.from(descripcion.value).length;
                }

                descripcion.addEventListener("input", actualizarContador);
                actualizarContador();
            }
        });
    </script>

</body>
</html>
