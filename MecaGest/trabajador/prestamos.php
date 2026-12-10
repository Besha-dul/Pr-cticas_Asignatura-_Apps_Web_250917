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
    $cliente_id = filter_input(INPUT_POST, "cliente_id", FILTER_VALIDATE_INT);
    $catalogo_id = filter_input(INPUT_POST, "catalogo_id", FILTER_VALIDATE_INT);
    $cantidad = filter_input(INPUT_POST, "cantidad", FILTER_VALIDATE_INT);
    $tipo_operacion = $_POST["tipo_operacion"] ?? "";
    $motivo = trim($_POST["motivo"] ?? "");

    if (!$cliente_id || !$catalogo_id || !$cantidad || $cantidad < 1 || $motivo === "" || !in_array($tipo_operacion, ["prestamo", "entrega"], true)) {
        $mensaje = "Completa todos los campos con información válida.";
        $tipo_mensaje = "error";
    } else {
        try {
            mysqli_begin_transaction($conexion);

            $consulta_cliente = mysqli_prepare($conexion, "SELECT id FROM usuarios WHERE id = ? AND rol = 'cliente' AND estado = 'activo' FOR UPDATE");
            mysqli_stmt_bind_param($consulta_cliente, "i", $cliente_id);
            mysqli_stmt_execute($consulta_cliente);
            $cliente = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta_cliente));
            mysqli_stmt_close($consulta_cliente);
            if (!$cliente) {
                throw new Exception("El cliente seleccionado no existe o está inactivo.");
            }

            $consulta_articulo = mysqli_prepare($conexion, "SELECT id, categoria, cantidad FROM catalogo WHERE id = ? AND estado = 'activo' FOR UPDATE");
            mysqli_stmt_bind_param($consulta_articulo, "i", $catalogo_id);
            mysqli_stmt_execute($consulta_articulo);
            $articulo = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta_articulo));
            mysqli_stmt_close($consulta_articulo);
            if (!$articulo) {
                throw new Exception("El artículo no existe o está inactivo.");
            }

            $categoria_esperada = $tipo_operacion === "prestamo" ? "herramienta" : "refaccion";
            if ($articulo["categoria"] !== $categoria_esperada) {
                throw new Exception($tipo_operacion === "prestamo"
                    ? "Para registrar un préstamo debes seleccionar una herramienta."
                    : "Para registrar una entrega debes seleccionar una refacción.");
            }
            if ($cantidad > (int) $articulo["cantidad"]) {
                throw new Exception("No hay suficientes unidades disponibles. Existencias actuales: " . (int) $articulo["cantidad"] . ".");
            }

            $estado = $tipo_operacion === "prestamo" ? "prestado" : "entregado";
            $insertar = mysqli_prepare($conexion,
                "INSERT INTO prestamos (trabajador_id, cliente_id, receptor_id, catalogo_id, tipo_operacion, cantidad, motivo, estado)
                 VALUES (?, ?, NULL, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($insertar, "iiisiss", $trabajador_id, $cliente_id, $catalogo_id, $tipo_operacion, $cantidad, $motivo, $estado);
            mysqli_stmt_execute($insertar);
            $operacion_id = mysqli_insert_id($conexion);
            mysqli_stmt_close($insertar);

            $descontar = mysqli_prepare($conexion, "UPDATE catalogo SET cantidad = cantidad - ? WHERE id = ? AND cantidad >= ?");
            mysqli_stmt_bind_param($descontar, "iii", $cantidad, $catalogo_id, $cantidad);
            mysqli_stmt_execute($descontar);
            if (mysqli_stmt_affected_rows($descontar) !== 1) {
                throw new Exception("No fue posible actualizar el inventario. Verifica las existencias.");
            }
            mysqli_stmt_close($descontar);

            $insertar_movimiento = mysqli_prepare($conexion, "INSERT INTO movimientos (prestamo_id, usuario_id, tipo, cantidad) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($insertar_movimiento, "iisi", $operacion_id, $trabajador_id, $tipo_operacion, $cantidad);
            mysqli_stmt_execute($insertar_movimiento);
            mysqli_stmt_close($insertar_movimiento);

            mysqli_commit($conexion);
            $mensaje = $tipo_operacion === "prestamo"
                ? "Préstamo de herramienta registrado. La herramienta queda pendiente de devolución."
                : "Entrega de refacción registrada. Las existencias se actualizaron correctamente.";
            $tipo_mensaje = "exito";
        } catch (Throwable $error) {
            mysqli_rollback($conexion);
            $mensaje = $error->getMessage();
            $tipo_mensaje = "error";
        }
    }
}

$clientes = mysqli_query($conexion, "SELECT id, nombre, apellidos, correo FROM usuarios WHERE rol = 'cliente' AND estado = 'activo' ORDER BY nombre, apellidos");
$herramientas = mysqli_query($conexion, "SELECT id, nombre, cantidad FROM catalogo WHERE categoria = 'herramienta' AND estado = 'activo' AND cantidad > 0 ORDER BY nombre");
$refacciones = mysqli_query($conexion, "SELECT id, nombre, cantidad FROM catalogo WHERE categoria = 'refaccion' AND estado = 'activo' AND cantidad > 0 ORDER BY nombre");

$recientes = mysqli_prepare($conexion,
    "SELECT p.id, p.tipo_operacion, p.cantidad, p.estado, p.fecha_prestamo, c.nombre AS articulo,
            u.nombre AS cliente_nombre, u.apellidos AS cliente_apellidos
     FROM prestamos p
     INNER JOIN catalogo c ON c.id = p.catalogo_id
     INNER JOIN usuarios u ON u.id = p.cliente_id
     WHERE p.trabajador_id = ?
     ORDER BY p.fecha_prestamo DESC LIMIT 10"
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
        <p>Registra herramientas prestadas y refacciones entregadas a clientes registrados.</p>
    </header>

    <?php if ($mensaje !== ""): ?>
        <div class="mensaje mensaje-<?php echo htmlspecialchars($tipo_mensaje); ?>" role="status"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>

    <section class="tarjeta">
        <h2>Nueva operación</h2>
        <p class="texto-ayuda">Selecciona el tipo de operación. El sistema mostrará únicamente los artículos de la categoría correspondiente.</p>
        <form method="POST" action="prestamos.php" class="formulario-operacion">
            <div class="campo">
                <label for="tipo_operacion">Tipo de operación</label>
                <select name="tipo_operacion" id="tipo_operacion" required>
                    <option value="prestamo">Préstamo de herramienta (debe regresar)</option>
                    <option value="entrega">Entrega de refacción (consumible)</option>
                </select>
            </div>
            <div class="campo">
                <label for="cliente_id">Cliente registrado</label>
                <select name="cliente_id" id="cliente_id" required>
                    <option value="">Selecciona un cliente</option>
                    <?php while ($cliente = mysqli_fetch_assoc($clientes)): ?>
                        <option value="<?php echo (int) $cliente["id"]; ?>"><?php echo htmlspecialchars(trim($cliente["nombre"] . " " . $cliente["apellidos"]) . " — " . $cliente["correo"]); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="campo">
                <label for="catalogo_id">Artículo</label>
                <select name="catalogo_id" id="catalogo_id" required>
                    <option value="">Selecciona un artículo</option>
                    <optgroup label="Herramientas" data-tipo="prestamo">
                        <?php while ($articulo = mysqli_fetch_assoc($herramientas)): ?>
                            <option value="<?php echo (int) $articulo["id"]; ?>" data-tipo="prestamo"><?php echo htmlspecialchars($articulo["nombre"] . " — disponibles: " . $articulo["cantidad"]); ?></option>
                        <?php endwhile; ?>
                    </optgroup>
                    <optgroup label="Refacciones" data-tipo="entrega">
                        <?php while ($articulo = mysqli_fetch_assoc($refacciones)): ?>
                            <option value="<?php echo (int) $articulo["id"]; ?>" data-tipo="entrega"><?php echo htmlspecialchars($articulo["nombre"] . " — disponibles: " . $articulo["cantidad"]); ?></option>
                        <?php endwhile; ?>
                    </optgroup>
                </select>
            </div>
            <div class="campo">
                <label for="cantidad">Cantidad</label>
                <input type="number" name="cantidad" id="cantidad" min="1" step="1" required>
            </div>
            <div class="campo campo-completo">
                <label for="motivo">Motivo / descripción del trabajo</label>
                <textarea name="motivo" id="motivo" rows="3" maxlength="1000" required placeholder="Describe brevemente para qué se utiliza el artículo..."></textarea>
            </div>
            <div class="campo-completo nota-operacion" id="nota-operacion">Las herramientas deben regresar al taller cuando termine el trabajo.</div>
            <div class="campo-completo"><button type="submit" class="boton">Registrar operación</button></div>
        </form>
    </section>

    <section class="tarjeta">
        <h2>Mis operaciones recientes</h2>
        <div class="tabla-contenedor">
            <table>
                <thead><tr><th>Artículo</th><th>Cliente</th><th>Tipo</th><th>Cantidad</th><th>Estado</th><th>Fecha</th></tr></thead>
                <tbody>
                <?php if (mysqli_num_rows($operaciones_recientes) > 0): ?>
                    <?php while ($op = mysqli_fetch_assoc($operaciones_recientes)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($op["articulo"]); ?></td>
                        <td><?php echo htmlspecialchars(trim($op["cliente_nombre"] . " " . $op["cliente_apellidos"])); ?></td>
                        <td><?php echo $op["tipo_operacion"] === "prestamo" ? "Préstamo" : "Entrega"; ?></td>
                        <td><?php echo (int) $op["cantidad"]; ?></td>
                        <td><span class="estado estado-<?php echo htmlspecialchars($op["estado"]); ?>"><?php echo htmlspecialchars(ucwords(str_replace("_", " ", $op["estado"]))); ?></span></td>
                        <td><?php echo htmlspecialchars($op["fecha_prestamo"]); ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="tabla-vacia">Todavía no has registrado operaciones.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <nav class="navegacion-pie"><a href="dashboard.php">← Volver al panel</a><a class="enlace-salir" href="../cerrar_sesion.php">Cerrar sesión</a></nav>
</main>
<script>
const tipoSelect = document.getElementById('tipo_operacion');
const articuloSelect = document.getElementById('catalogo_id');
const nota = document.getElementById('nota-operacion');
function filtrarArticulos() {
    const tipo = tipoSelect.value;
    articuloSelect.value = '';
    [...articuloSelect.options].forEach(opcion => {
        if (!opcion.value) return;
        opcion.hidden = opcion.dataset.tipo !== tipo;
    });
    [...articuloSelect.querySelectorAll('optgroup')].forEach(grupo => {
        grupo.hidden = grupo.dataset.tipo !== tipo;
    });
    nota.textContent = tipo === 'prestamo'
        ? 'Las herramientas son reutilizables y deben regresar al taller cuando termine el trabajo.'
        : 'Las refacciones se entregan al cliente y solo regresan al inventario si resultan defectuosas.';
}
tipoSelect.addEventListener('change', filtrarArticulos);
filtrarArticulos();
</script>
</body>
</html>
