<?php
session_start();
require_once "../includes/conexion.php";

if (!isset($_SESSION["id"], $_SESSION["rol"]) || $_SESSION["rol"] !== "trabajador") {
    header("Location: ../login_trabajador.php");
    exit();
}

$consulta_inventario = mysqli_query($conexion,
    "SELECT id, nombre, descripcion, categoria, cantidad, estado
     FROM catalogo ORDER BY categoria, nombre"
);
$consulta_movimientos = mysqli_query($conexion,
    "SELECT m.tipo, m.cantidad, m.fecha_movimiento, c.nombre AS articulo,
            u.nombre AS trabajador_nombre, u.apellidos AS trabajador_apellidos,
            p.tipo_operacion
     FROM movimientos m
     INNER JOIN prestamos p ON m.prestamo_id = p.id
     INNER JOIN catalogo c ON p.catalogo_id = c.id
     INNER JOIN usuarios u ON m.usuario_id = u.id
     ORDER BY m.fecha_movimiento DESC LIMIT 25"
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario | MecaGest</title>
    <link rel="stylesheet" href="../css/estilos.css?v=5">
</head>
<body>
<main class="panel-principal">
    <header class="encabezado-panel">
        <span class="sobrelinea">EXISTENCIAS DEL TALLER</span>
        <h1>Inventario</h1>
        <p>Consulta las cantidades disponibles de herramientas y refacciones, así como el historial de movimientos.</p>
    </header>

    <section class="tarjeta">
        <h2>Existencias actuales</h2>
        <div class="tabla-contenedor">
            <table>
                <thead><tr><th>Artículo</th><th>Descripción</th><th>Categoría</th><th>Disponibles</th><th>Estado</th></tr></thead>
                <tbody>
                <?php if (mysqli_num_rows($consulta_inventario) > 0): ?>
                    <?php while ($articulo = mysqli_fetch_assoc($consulta_inventario)): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($articulo["nombre"]); ?></strong></td>
                        <td><?php echo htmlspecialchars($articulo["descripcion"] ?? "—"); ?></td>
                        <td><span class="etiqueta-categoria"><?php echo htmlspecialchars(ucfirst($articulo["categoria"])); ?></span></td>
                        <td><strong><?php echo (int) $articulo["cantidad"]; ?></strong></td>
                        <td><span class="estado estado-<?php echo htmlspecialchars($articulo["estado"]); ?>"><?php echo htmlspecialchars(ucfirst($articulo["estado"])); ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="tabla-vacia">Todavía no hay artículos registrados.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="tarjeta">
        <h2>Movimientos recientes</h2>
        <p class="texto-ayuda">Historial de préstamos, entregas y devoluciones registradas en el sistema.</p>
        <div class="tabla-contenedor">
            <table>
                <thead><tr><th>Artículo</th><th>Movimiento</th><th>Cantidad</th><th>Registró</th><th>Fecha</th></tr></thead>
                <tbody>
                <?php if (mysqli_num_rows($consulta_movimientos) > 0): ?>
                    <?php while ($movimiento = mysqli_fetch_assoc($consulta_movimientos)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($movimiento["articulo"]); ?></td>
                        <td><?php
                            $etiquetas = ["prestamo" => "Préstamo de herramienta", "entrega" => "Entrega de refacción", "devolucion" => "Devolución"];
                            echo htmlspecialchars($etiquetas[$movimiento["tipo"]] ?? ucfirst($movimiento["tipo"]));
                        ?></td>
                        <td><?php echo (int) $movimiento["cantidad"]; ?></td>
                        <td><?php echo htmlspecialchars(trim($movimiento["trabajador_nombre"] . " " . $movimiento["trabajador_apellidos"])); ?></td>
                        <td><?php echo htmlspecialchars($movimiento["fecha_movimiento"]); ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="tabla-vacia">Todavía no hay movimientos registrados.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <nav class="navegacion-pie"><a href="dashboard.php">← Volver al panel</a><a class="enlace-salir" href="../cerrar_sesion.php">Cerrar sesión</a></nav>
</main>
</body>
</html>
