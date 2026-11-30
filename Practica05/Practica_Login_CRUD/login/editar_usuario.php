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
    <title>Editar usuario</title>
</head>
<body>

    <h1>Editar usuario</h1>

    <form action="actualizar_usuario.php" method="POST">

        <input type="hidden" name="id"
        value="<?php echo $usuario["id"]; ?>">

        <label>Nombre:</label><br>
        <input type="text" name="nombre"
        value="<?php echo htmlspecialchars($usuario["nombre"]); ?>"
        required>
        <br><br>

        <label>Correo:</label><br>
        <input type="email" name="email"
        value="<?php echo htmlspecialchars($usuario["email"]); ?>"
        required>
        <br><br>

        <button type="submit">Guardar cambios</button>

    </form>

    <p><a href="usuarios.php">Volver a usuarios</a></p>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
mysqli_close($conexion);
?>
