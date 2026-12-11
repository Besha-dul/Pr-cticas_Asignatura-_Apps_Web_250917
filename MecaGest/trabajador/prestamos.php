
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

// Registrar operación
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $receptor_id = filter_input(INPUT_POST, "receptor_id", FILTER_VALIDATE_INT);
    $catalogo_id = filter_input(INPUT_POST, "catalogo_id", FILTER_VALIDATE_INT);
    $cantidad = filter_input(INPUT_POST, "cantidad", FILTER_VALIDATE_INT);
    $tipo_operacion = $_POST["tipo_operacion"] ?? "";
    $motivo = trim($_POST["motivo"] ?? "");

    if (
        !$receptor_id ||
        !$catalogo_id ||
        !$cantidad ||
        $cantidad < 1 ||
        $motivo === "" ||
        mb_strlen($motivo) > 500 ||
        !in_array($tipo_operacion, ["prestamo", "entrega"], true)
    ) {
        $mensaje = "No se pudo registrar la operación. Verifica los datos ingresados.";
        $tipo_mensaje = "error";

    } else {

        try {
            mysqli_begin_transaction($conexion);

            // Determinar quién puede recibir la operación
            $rol_receptor = $tipo_operacion === "prestamo"
                ? "trabajador"
                : "cliente";

            $consulta_receptor = mysqli_prepare(
                $conexion,
                "SELECT id FROM usuarios
                 WHERE id = ? AND rol = ? AND estado = 'activo'
                 FOR UPDATE"
            );

            mysqli_stmt_bind_param(
                $consulta_receptor,
                "is",
                $receptor_id,
                $rol_receptor
            );

            mysqli_stmt_execute($consulta_receptor);
            $receptor = mysqli_fetch_assoc(
                mysqli_stmt_get_result($consulta_receptor)
            );
            mysqli_stmt_close($consulta_receptor);

            if (!$receptor) {
                throw new Exception("El receptor seleccionado no existe o no está activo.");
            }

            // Comprobar artículo y existencias
            $consulta_articulo = mysqli_prepare(
                $conexion,
                "SELECT id, categoria, cantidad
                 FROM catalogo
                 WHERE id = ? AND estado = 'activo'
                 FOR UPDATE"
            );

            mysqli_stmt_bind_param(
                $consulta_articulo,
                "i",
                $catalogo_id
            );

            mysqli_stmt_execute($consulta_articulo);
            $articulo = mysqli_fetch_assoc(
                mysqli_stmt_get_result($consulta_articulo)
            );
            mysqli_stmt_close($consulta_articulo);

            if (!$articulo) {
                throw new Exception("El artículo no existe o está inactivo.");
            }

            $categoria_esperada = $tipo_operacion === "prestamo"
                ? "herramienta"
                : "refaccion";

            if ($articulo["categoria"] !== $categoria_esperada) {
                throw new Exception("El artículo no corresponde al tipo de operación.");
            }

            if ($cantidad > (int) $articulo["cantidad"]) {
                throw new Exception(
                    "No hay suficientes unidades disponibles. Existencias actuales: " .
                    (int) $articulo["cantidad"] . "."
                );
            }

            // Guardar el receptor en la columna correspondiente
            $cliente_id = null;
            $trabajador_receptor_id = null;

            if ($tipo_operacion === "prestamo") {
                $trabajador_receptor_id = $receptor_id;
                $estado = "prestado";
            } else {
                $cliente_id = $receptor_id;
                $estado = "entregado";
            }

            // Registrar operación
            $insertar = mysqli_prepare(
                $conexion,
                "INSERT INTO prestamos
                (trabajador_id, cliente_id, receptor_id, catalogo_id,
                 tipo_operacion, cantidad, motivo, estado)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $insertar,
                "iiiisiss",
                $trabajador_id,
                $cliente_id,
                $trabajador_receptor_id,
                $catalogo_id,
                $tipo_operacion,
                $cantidad,
                $motivo,
                $estado
            );

            mysqli_stmt_execute($insertar);
            $operacion_id = mysqli_insert_id($conexion);
            mysqli_stmt_close($insertar);

            // Descontar existencias
            $descontar = mysqli_prepare(
                $conexion,
                "UPDATE catalogo
                 SET cantidad = cantidad - ?
                 WHERE id = ? AND cantidad >= ?"
            );

            mysqli_stmt_bind_param(
                $descontar,
                "iii",
                $cantidad,
                $catalogo_id,
                $cantidad
            );

            mysqli_stmt_execute($descontar);

            if (mysqli_stmt_affected_rows($descontar) !== 1) {
                throw new Exception("No fue posible actualizar el inventario.");
            }

            mysqli_stmt_close($descontar);

            // Registrar movimiento
            $insertar_movimiento = mysqli_prepare(
                $conexion,
                "INSERT INTO movimientos
                (prestamo_id, usuario_id, tipo, cantidad)
                VALUES (?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $insertar_movimiento,
                "iisi",
                $operacion_id,
                $trabajador_id,
                $tipo_operacion,
                $cantidad
            );

            mysqli_stmt_execute($insertar_movimiento);
            mysqli_stmt_close($insertar_movimiento);

            mysqli_commit($conexion);

            $mensaje = $tipo_operacion === "prestamo"
                ? "Préstamo de herramienta registrado correctamente."
                : "Entrega de refacción registrada correctamente.";

            $tipo_mensaje = "exito";

        } catch (Throwable $error) {

            mysqli_rollback($conexion);

            $mensaje = $error->getMessage();
            $tipo_mensaje = "error";
        }
    }
}

// Obtener trabajadores activos
$trabajadores = mysqli_query(
    $conexion,
    "SELECT id, nombre, apellidos, usuario
     FROM usuarios
     WHERE rol = 'trabajador'
     AND estado = 'activo'
     ORDER BY nombre, apellidos"
);

// Obtener clientes activos
$clientes = mysqli_query(
    $conexion,
    "SELECT id, nombre, apellidos, correo
     FROM usuarios
     WHERE rol = 'cliente'
     AND estado = 'activo'
     ORDER BY nombre, apellidos"
);

// Obtener herramientas disponibles
$herramientas = mysqli_query(
    $conexion,
    "SELECT id, nombre, cantidad
     FROM catalogo
     WHERE categoria = 'herramienta'
     AND estado = 'activo'
     AND cantidad > 0
     ORDER BY nombre"
);

// Obtener refacciones disponibles
$refacciones = mysqli_query(
    $conexion,
    "SELECT id, nombre, cantidad
     FROM catalogo
     WHERE categoria = 'refaccion'
     AND estado = 'activo'
     AND cantidad > 0
     ORDER BY nombre"
);

// Operaciones recientes
$recientes = mysqli_prepare(
    $conexion,
    "SELECT
        p.id,
        p.tipo_operacion,
        p.cantidad,
        p.estado,
        p.fecha_prestamo,
        c.nombre AS articulo,
        u.nombre AS receptor_nombre,
        u.apellidos AS receptor_apellidos
     FROM prestamos p
     INNER JOIN catalogo c ON c.id = p.catalogo_id
     INNER JOIN usuarios u
        ON u.id = COALESCE(p.cliente_id, p.receptor_id)
     WHERE p.trabajador_id = ?
     ORDER BY p.fecha_prestamo DESC
     LIMIT 10"
);

mysqli_stmt_bind_param($recientes, "i", $trabajador_id);
mysqli_stmt_execute($recientes);
$operaciones_recientes = mysqli_stmt_get_result($recientes);

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Préstamos y entregas | MecaGest</title>

    <link rel="stylesheet" href="../css/estilos.css?v=5">
</head>

<body>

<main class="panel-principal">

    <header class="encabezado-panel">
        <span class="sobrelinea">MÓDULO DE OPERACIONES</span>

        <h1>Préstamos y entregas</h1>

        <p>
            Registra herramientas prestadas a trabajadores y refacciones
            entregadas a clientes registrados.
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

        <h2>Nueva operación</h2>

        <p class="texto-ayuda">
            Selecciona el tipo de operación. El sistema mostrará
            únicamente los receptores y artículos correspondientes.
        </p>

        <form
            method="POST"
            action="prestamos.php"
            class="formulario-operacion"
            id="formulario-operacion"
            novalidate
        >

            <!-- Tipo de operación -->
            <div class="campo">

                <label for="tipo_operacion">
                    Tipo de operación
                </label>

                <select
                    name="tipo_operacion"
                    id="tipo_operacion"
                    required
                >
                    <option value="prestamo">
                        Préstamo de herramienta (debe regresar)
                    </option>

                    <option value="entrega">
                        Entrega de refacción (consumible)
                    </option>
                </select>

            </div>

            <!-- Receptor -->
            <div class="campo">

                <label for="receptor_id" id="etiqueta-receptor">
                    Trabajador que recibe
                </label>

                <select
                    name="receptor_id"
                    id="receptor_id"
                    required
                >

                    <option value="">
                        Selecciona un usuario
                    </option>

                    <optgroup label="Trabajadores" data-tipo="prestamo">

                        <?php while ($trabajador = mysqli_fetch_assoc($trabajadores)): ?>

                            <option value="<?php echo (int) $trabajador["id"]; ?>">
                                <?php
                                echo htmlspecialchars(
                                    trim($trabajador["nombre"] . " " . $trabajador["apellidos"]) .
                                    " — " . $trabajador["usuario"]
                                );
                                ?>
                            </option>

                        <?php endwhile; ?>

                    </optgroup>

                    <optgroup label="Clientes" data-tipo="entrega">

                        <?php while ($cliente = mysqli_fetch_assoc($clientes)): ?>

                            <option value="<?php echo (int) $cliente["id"]; ?>">
                                <?php
                                echo htmlspecialchars(
                                    trim($cliente["nombre"] . " " . $cliente["apellidos"]) .
                                    " — " . $cliente["correo"]
                                );
                                ?>
                            </option>

                        <?php endwhile; ?>

                    </optgroup>

                </select>

            </div>

            <!-- Artículo -->
            <div class="campo">

                <label for="catalogo_id">
                    Artículo
                </label>

                <select
                    name="catalogo_id"
                    id="catalogo_id"
                    required
                >

                    <option value="">
                        Selecciona un artículo
                    </option>

                    <optgroup label="Herramientas" data-tipo="prestamo">

                        <?php while ($articulo = mysqli_fetch_assoc($herramientas)): ?>

                            <option
                                value="<?php echo (int) $articulo["id"]; ?>"
                                data-tipo="prestamo"
                                data-stock="<?php echo (int) $articulo["cantidad"]; ?>"
                            >
                                <?php
                                echo htmlspecialchars(
                                    $articulo["nombre"] .
                                    " — disponibles: " . $articulo["cantidad"]
                                );
                                ?>
                            </option>

                        <?php endwhile; ?>

                    </optgroup>

                    <optgroup label="Refacciones" data-tipo="entrega">

                        <?php while ($articulo = mysqli_fetch_assoc($refacciones)): ?>

                            <option
                                value="<?php echo (int) $articulo["id"]; ?>"
                                data-tipo="entrega"
                                data-stock="<?php echo (int) $articulo["cantidad"]; ?>"
                            >
                                <?php
                                echo htmlspecialchars(
                                    $articulo["nombre"] .
                                    " — disponibles: " . $articulo["cantidad"]
                                );
                                ?>
                            </option>

                        <?php endwhile; ?>

                    </optgroup>

                </select>

            </div>

            <!-- Cantidad -->
            <div class="campo">

                <label for="cantidad">
                    Cantidad
                </label>

                <input
                    type="number"
                    name="cantidad"
                    id="cantidad"
                    min="1"
                    step="1"
                    required
                >

            </div>

            <!-- Descripción -->
            <div class="campo campo-completo">

                <label for="motivo">
                    Motivo / descripción del trabajo
                </label>

                <textarea
                    name="motivo"
                    id="motivo"
                    rows="3"
                    maxlength="500"
                    required
                    placeholder="Describe brevemente para qué se utiliza el artículo..."
                ></textarea>

                <small id="contador-motivo" class="contador-caracteres">
                    0 / 500 caracteres
                </small>

            </div>

            <!-- Nota -->
            <div
                class="campo-completo nota-operacion"
                id="nota-operacion"
            >
                Las herramientas son reutilizables y deben regresar
                al taller cuando termine el trabajo.
            </div>

            <!-- Botón -->
            <div class="campo-completo">

                <button type="submit" class="boton">
                    Registrar operación
                </button>

            </div>

        </form>

    </section>

    <!-- Operaciones recientes -->
    <section class="tarjeta">

        <h2>Mis operaciones recientes</h2>

        <div class="tabla-contenedor">

            <table>

                <thead>
                    <tr>
                        <th>Artículo</th>
                        <th>Receptor</th>
                        <th>Tipo</th>
                        <th>Cantidad</th>
                        <th>Estado</th>
                        <th>Fecha</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($operaciones_recientes) > 0): ?>

                        <?php while ($op = mysqli_fetch_assoc($operaciones_recientes)): ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($op["articulo"]); ?>
                                </td>

                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        trim($op["receptor_nombre"] . " " . $op["receptor_apellidos"])
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php
                                    echo $op["tipo_operacion"] === "prestamo"
                                        ? "Préstamo"
                                        : "Entrega";
                                    ?>
                                </td>

                                <td>
                                    <?php echo (int) $op["cantidad"]; ?>
                                </td>

                                <td>
                                    <span class="estado estado-<?php echo htmlspecialchars($op["estado"]); ?>">
                                        <?php
                                        echo htmlspecialchars(
                                            ucwords(str_replace("_", " ", $op["estado"]))
                                        );
                                        ?>
                                    </span>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($op["fecha_prestamo"]); ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="tabla-vacia">
                                Todavía no has registrado operaciones.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <nav class="navegacion-pie">

        <a href="dashboard.php">
            ← Volver al panel
        </a>

        <a class="enlace-salir" href="../cerrar_sesion.php">
            Cerrar sesión
        </a>

    </nav>

</main>

<script>


const formulario = document.getElementById("formulario-operacion");

const tipoSelect = document.getElementById("tipo_operacion");
const receptorSelect = document.getElementById("receptor_id");
const etiquetaReceptor = document.getElementById("etiqueta-receptor");
const articuloSelect = document.getElementById("catalogo_id");
const cantidadInput = document.getElementById("cantidad");
const motivoInput = document.getElementById("motivo");
const contadorMotivo = document.getElementById("contador-motivo");
const nota = document.getElementById("nota-operacion");

// Actualizar receptores y artículos
function actualizarFormulario() {

    const tipo = tipoSelect.value;

    receptorSelect.value = "";

    etiquetaReceptor.textContent =
        tipo === "prestamo"
            ? "Trabajador que recibe"
            : "Cliente que recibe";

    receptorSelect.querySelectorAll("optgroup").forEach(grupo => {
        const visible = grupo.dataset.tipo === tipo;
        grupo.hidden = !visible;
        grupo.disabled = !visible;
    });

    articuloSelect.value = "";

    articuloSelect.querySelectorAll("optgroup").forEach(grupo => {
        const visible = grupo.dataset.tipo === tipo;
        grupo.hidden = !visible;
        grupo.disabled = !visible;
    });

    cantidadInput.value = "";
    cantidadInput.removeAttribute("max");

    nota.textContent =
        tipo === "prestamo"
            ? "Las herramientas son reutilizables y deben regresar al taller cuando termine el trabajo."
            : "Las refacciones se entregan al cliente y solo regresan al inventario si resultan defectuosas.";
}

// Actualizar existencias máximas
articuloSelect.addEventListener("change", function () {

    const opcion = articuloSelect.selectedOptions[0];

    cantidadInput.value = "";

    if (opcion && opcion.dataset.stock) {
        cantidadInput.max = opcion.dataset.stock;
    } else {
        cantidadInput.removeAttribute("max");
    }
});

// Contador de descripción
motivoInput.addEventListener("input", function () {
    contadorMotivo.textContent =
        motivoInput.value.length + " / 500 caracteres";
});

// Validar formulario antes de registrar
formulario.addEventListener("submit", function (evento) {

    const faltantes = [];

    if (!tipoSelect.value) {
        faltantes.push("Tipo de operación");
    }

    if (!receptorSelect.value) {
        faltantes.push(
            tipoSelect.value === "prestamo"
                ? "Trabajador que recibe"
                : "Cliente que recibe"
        );
    }

    if (!articuloSelect.value) {
        faltantes.push("Artículo");
    }

    if (!cantidadInput.value.trim()) {
        faltantes.push("Cantidad");
    } else {
        const cantidad = Number(cantidadInput.value);
        const maximo = Number(cantidadInput.max);

        if (!Number.isInteger(cantidad) || cantidad < 1) {
            faltantes.push("Cantidad válida (mínimo 1)");
        } else if (maximo > 0 && cantidad > maximo) {
            faltantes.push("Cantidad disponible en inventario");
        }
    }

    if (!motivoInput.value.trim()) {
        faltantes.push("Motivo / descripción del trabajo");
    }

    if (motivoInput.value.length > 500) {
        faltantes.push("Descripción de máximo 500 caracteres");
    }

    if (faltantes.length > 0) {
        evento.preventDefault();

        alert(
            "No se puede registrar la operación.\n\n" +
            "Revisa los siguientes campos:\n\n- " +
            faltantes.join("\n- ")
        );
    }
});

// Inicializar
tipoSelect.addEventListener("change", actualizarFormulario);
actualizarFormulario();


</script>

</body>
</html>
