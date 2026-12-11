
<?php
session_start();

if (!isset($_SESSION["id"]) || $_SESSION["rol"] !== "cliente") {
    header("Location: ../login_cliente.php");
    exit();
}

require_once "../includes/conexion.php";

$id = (int) $_SESSION["id"];

$sql = "SELECT nombre, apellidos, correo, telefono, fecha_registro
        FROM usuarios
        WHERE id = ? AND rol = 'cliente'";

$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$resultado = mysqli_stmt_get_result($stmt);
$cliente = mysqli_fetch_assoc($resultado);

mysqli_stmt_close($stmt);

if (!$cliente) {
    die("No se encontró la información del cliente.");
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi perfil - MecaGest</title>
    <link rel="stylesheet" href="../css/estilos.css?v=8">
</head>

<body>

<main class="panel-principal tarjeta cliente-panel">

    <header class="encabezado-panel">
        <span class="sobrelinea">ÁREA DE CLIENTES</span>
        <h1>Mi perfil</h1>
        <p>Consulta tu información personal.</p>
    </header>

    <section class="tarjeta">
        <h2>Mis datos personales</h2>

        <p><strong>Nombre:</strong>
            <?php echo htmlspecialchars($cliente["nombre"]); ?>
        </p>

        <p><strong>Apellidos:</strong>
            <?php echo htmlspecialchars($cliente["apellidos"] ?? "No registrados"); ?>
        </p>

        <p><strong>Correo electrónico:</strong>
            <?php echo htmlspecialchars($cliente["correo"]); ?>
        </p>

        <p><strong>Teléfono:</strong>
            <?php echo htmlspecialchars($cliente["telefono"] ?? "No registrado"); ?>
        </p>

        <p><strong>Fecha de registro:</strong>
            <?php echo htmlspecialchars($cliente["fecha_registro"]); ?>
        </p>

        <p><strong>Tipo de cuenta:</strong> Cliente</p>
    </section>

    <p>
        <a href="dashboard.php">← Volver al panel principal</a>
    </p>

</main>

</body>
</html>
