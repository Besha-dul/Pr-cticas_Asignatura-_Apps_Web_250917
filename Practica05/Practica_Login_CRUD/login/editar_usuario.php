
<?php
session_start();

if (!isset($_SESSION["id"])) {
    header("Location: index.php");
    exit();
}

require "conexion.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    die("ID no válido.");
}

$sql = "SELECT id, nombre, email FROM usuarios WHERE id = ?";

$stmt = mysqli_prepare($conexion, $sql);

mysqli_stmt_bind_param($stmt, "i", $id);

mysqli_stmt_execute($stmt);

$resultado = mysqli_stmt_get_result($stmt);

$usuario = mysqli_fetch_assoc($resultado);

if (!$usuario) {
    die("Usuario no encontrado.");
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>MecaGest | Editar usuario</title>

    <link rel="stylesheet" href="css/styles.css">
</head>

<body class="form-page">

    <div class="auth-brand">
        <h1>MECA<span>GEST</span></h1>
        <p>Gestión inteligente de talleres mecánicos</p>
    </div>

    <div class="form-container">

        <h2>Editar usuario</h2>

        <p>Modifica los datos del usuario seleccionado.</p>

        <form action="actualizar_usuario.php" method="POST">

            <label>ID de usuario:</label>

            <input
                type="text"
                value="<?php echo $usuario["id"]; ?>"
                disabled
            >

            <input
                type="hidden"
                name="id"
                value="<?php echo $usuario["id"]; ?>"
            >

            <label>Nombre completo:</label>

            <input
                type="text"
                name="nombre"
                value="<?php echo htmlspecialchars($usuario["nombre"], ENT_QUOTES, 'UTF-8'); ?>"
                required
            >

            <label>Correo electrónico:</label>

            <input
                type="email"
                name="email"
                value="<?php echo htmlspecialchars($usuario["email"], ENT_QUOTES, 'UTF-8'); ?>"
                required
            >

            <button type="submit">Guardar cambios</button>

        </form>

        <a href="usuarios.php">← Volver al listado</a>

    </div>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
mysqli_close($conexion);
?>
