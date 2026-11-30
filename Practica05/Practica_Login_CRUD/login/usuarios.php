<?php
session_start();

if (!isset($_SESSION["id"])) {
    header("Location: index.php");
    exit();
}

require "conexion.php";

$sql = "SELECT id, nombre, email, status FROM usuarios";
$resultado = mysqli_query($conexion, $sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Lista de usuarios</title>
</head>
<body>

    <h1>Usuarios registrados</h1>

    <p>
        <a href="dashboard.php">Volver al panel</a>
    </p>

    <table border="1" cellpadding="8">
        <tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Correo</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>

        <?php while ($usuario = mysqli_fetch_assoc($resultado)) { ?>
        <tr>
            <td><?php echo $usuario["id"]; ?></td>

            <td>
                <?php echo htmlspecialchars($usuario["nombre"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($usuario["email"]); ?>
            </td>

            <td>
                <?php echo $usuario["status"] == 1 ? "Activo" : "Inactivo"; ?>
            </td>

            <td>
                <a href="editar_usuario.php?id=<?php echo $usuario["id"]; ?>">
                    Editar
                </a>

                <form action="cambiar_estado.php" method="POST">
                    <input type="hidden" name="id"
                    value="<?php echo $usuario["id"]; ?>">

                    <button type="submit">Cambiar estado</button>
                </form>

                <form action="eliminar_usuario.php" method="POST"
                onsubmit="return confirm('¿Seguro que deseas eliminar este usuario?');">

                    <input type="hidden" name="id"
                    value="<?php echo $usuario["id"]; ?>">

                    <button type="submit">Eliminar</button>
                </form>
            </td>
        </tr>
        <?php } ?>

    </table>

</body>
</html>

<?php
mysqli_close($conexion);
?>
