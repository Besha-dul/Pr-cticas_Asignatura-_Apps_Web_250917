
<?php
session_start();

if (!isset($_SESSION["id"])) {
    header("Location: index.php");
    exit();
}

// Recuperar mensajes de operaciones
$mensaje_usuario = $_SESSION["mensaje_usuario"] ?? null;
unset($_SESSION["mensaje_usuario"]);

require "conexion.php";

$sql = "SELECT id, nombre, email, status FROM usuarios";
$resultado = mysqli_query($conexion, $sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>MecaGest | Gestión de usuarios</title>

    <link rel="stylesheet" href="css/styles.css">
</head>

<body class="users-page">

    <div class="users-container">

        <div class="users-header">
            <h2>Gestión de usuarios</h2>
            <p>Administración de usuarios registrados en MecaGest</p>
        </div>

        <div class="users-content">

            <!-- Mensajes de éxito o error -->
            <?php if ($mensaje_usuario) { ?>

                <div class="<?php echo $mensaje_usuario['tipo'] === 'exito' ? 'login-success' : 'login-error'; ?>">

                    <strong>
                        <?php
                        echo $mensaje_usuario['tipo'] === 'exito'
                            ? '¡Operación completada!'
                            : '¡No se pudo completar la operación!';
                        ?>
                    </strong>

                    <p>
                        <?php echo htmlspecialchars($mensaje_usuario['texto']); ?>
                    </p>

                </div>

            <?php } ?>

            <a href="dashboard.php">← Volver al panel principal</a>

            <table>

                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Correo electrónico</th>
                    <th>Estado</th>
                    <th>Editar</th>
                    <th>Estado</th>
                    <th>Eliminar</th>
                </tr>

                <?php while ($usuario = mysqli_fetch_assoc($resultado)) { ?>

                <tr>

                    <td>
                        <?php echo $usuario["id"]; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($usuario["nombre"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($usuario["email"]); ?>
                    </td>

                    <td>
                        <?php if ($usuario["status"] == 1) { ?>

                            <span class="estado-activo">Activo</span>

                        <?php } else { ?>

                            <span class="estado-inactivo">Inactivo</span>

                        <?php } ?>
                    </td>

                    <td>
                        <a href="editar_usuario.php?id=<?php echo $usuario["id"]; ?>">
                            <button type="button">Editar</button>
                        </a>
                    </td>

                    <td>
                        <form action="cambiar_estado.php" method="POST">

                            <input
                                type="hidden"
                                name="id"
                                value="<?php echo $usuario["id"]; ?>"
                            >

                            <button type="submit">
                                <?php echo $usuario["status"] == 1 ? "Desactivar" : "Activar"; ?>
                            </button>

                        </form>
                    </td>

                    <td>
                        <form action="eliminar_usuario.php" method="POST"
      onsubmit="return confirm('¿Estás seguro de que deseas eliminar este usuario? Esta acción no se puede deshacer.');">

                            <input
                                type="hidden"
                                name="id"
                                value="<?php echo $usuario["id"]; ?>"
                            >

                            <button type="submit">
                                Eliminar
                            </button>

                        </form>
                    </td>

                </tr>

                <?php } ?>

            </table>

        </div>

    </div>

</body>
</html>

<?php
mysqli_close($conexion);
?>
