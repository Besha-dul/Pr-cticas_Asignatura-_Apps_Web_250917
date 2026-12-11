
<?php
require_once "../includes/conexion.php";
require_once "../includes/funciones.php";

verificarRol("administrador");

$error = "";
$mensaje = "";

// Registrar un trabajador
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["registrar_trabajador"])) {

    $nombre = trim($_POST["nombre"] ?? "");
    $apellidos = trim($_POST["apellidos"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $usuario = trim($_POST["usuario"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $password = $_POST["password"] ?? "";

    // Calcular longitudes
    $longitud_nombre = mb_strlen($nombre, "UTF-8");
    $longitud_apellidos = mb_strlen($apellidos, "UTF-8");
    $longitud_correo = mb_strlen($correo, "UTF-8");
    $longitud_usuario = mb_strlen($usuario, "UTF-8");
    $longitud_password = strlen($password);

    // Validaciones
    if (
        $nombre === "" ||
        $apellidos === "" ||
        $correo === "" ||
        $usuario === "" ||
        $telefono === "" ||
        $password === ""
    ) {
        $error = "Completa todos los campos obligatorios.";

    } elseif (
        $longitud_nombre > 100 ||
        $longitud_apellidos > 100 ||
        $longitud_correo > 100 ||
        $longitud_usuario > 50
    ) {
        $error = "Verifica la cantidad de caracteres permitidos en los campos.";

    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "Ingresa un correo electrónico válido.";

    } elseif (!preg_match("/^[0-9]{10}$/", $telefono)) {
        $error = "El teléfono debe contener exactamente 10 dígitos numéricos.";

    } elseif ($longitud_password < 8 || $longitud_password > 64) {
        $error = "La contraseña debe tener entre 8 y 64 caracteres.";

    } elseif (!preg_match("/[A-Z]/", $password)) {
        $error = "La contraseña debe contener al menos una letra mayúscula.";

    } elseif (!preg_match("/[0-9]/", $password)) {
        $error = "La contraseña debe contener al menos un número.";

    } else {

        // Comprobar si el correo o usuario ya existen
        $consulta = "SELECT id FROM usuarios WHERE correo = ? OR usuario = ?";
        $stmt = mysqli_prepare($conexion, $consulta);

        mysqli_stmt_bind_param($stmt, "ss", $correo, $usuario);
        mysqli_stmt_execute($stmt);

        $resultado = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($resultado) > 0) {

            $error = "El correo o nombre de usuario ya está registrado.";

        } else {

            // Encriptar contraseña
            $password_segura = password_hash($password, PASSWORD_DEFAULT);

            // Registrar trabajador
            $consulta = "INSERT INTO usuarios
                (nombre, apellidos, correo, usuario, telefono, password, rol, estado)
                VALUES (?, ?, ?, ?, ?, ?, 'trabajador', 'activo')";

            $stmt_insertar = mysqli_prepare($conexion, $consulta);

            mysqli_stmt_bind_param(
                $stmt_insertar,
                "ssssss",
                $nombre,
                $apellidos,
                $correo,
                $usuario,
                $telefono,
                $password_segura
            );

            if (mysqli_stmt_execute($stmt_insertar)) {
                $mensaje = "Trabajador registrado correctamente.";
            } else {
                $error = "No se pudo registrar al trabajador.";
            }

            mysqli_stmt_close($stmt_insertar);
        }

        mysqli_stmt_close($stmt);
    }
}

// Activar o desactivar clientes y trabajadores
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["cambiar_estado"])) {

    $id = (int) ($_POST["id"] ?? 0);
    $nuevo_estado = $_POST["nuevo_estado"] ?? "";

    if ($id > 0 && in_array($nuevo_estado, ["activo", "inactivo"], true)) {

        $consulta = "UPDATE usuarios
                     SET estado = ?
                     WHERE id = ?
                     AND rol IN ('cliente', 'trabajador')";

        $stmt = mysqli_prepare($conexion, $consulta);
        mysqli_stmt_bind_param($stmt, "si", $nuevo_estado, $id);

        if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
            $mensaje = "Estado del usuario actualizado correctamente.";
        } else {
            $error = "No se pudo actualizar el estado del usuario.";
        }

        mysqli_stmt_close($stmt);

    } else {
        $error = "No se pudo procesar la solicitud.";
    }
}

// Consultar usuarios
$consulta = "SELECT id, nombre, apellidos, correo, usuario,
                    telefono, rol, estado, fecha_registro
             FROM usuarios
             ORDER BY fecha_registro DESC";

$resultado = mysqli_query($conexion, $consulta);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestión de usuarios - MecaGest</title>

    <link rel="stylesheet" href="../css/estilos.css?v=6">
</head>

<body>

    <main class="panel-principal">

        <header class="encabezado-panel">
            <h1>Gestión de usuarios</h1>
            <p>Administra las cuentas de clientes y trabajadores de MecaGest.</p>
            <p>Desde aquí también puedes registrar nuevos trabajadores.</p>
        </header>

        <?php if ($error !== ""): ?>
            <div class="mensaje mensaje-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($mensaje !== ""): ?>
            <div class="mensaje mensaje-exito">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <section class="tarjeta">

            <h2>Registrar nuevo trabajador</h2>

            <p>Completa el formulario para crear una cuenta de trabajador.</p>

            <form method="POST" action="">

                <label for="nombre">Nombre:</label>
                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    maxlength="100"
                    required
                >

                <label for="apellidos">Apellidos:</label>
                <input
                    type="text"
                    id="apellidos"
                    name="apellidos"
                    maxlength="100"
                    required
                >

                <label for="correo">Correo electrónico:</label>
                <input
                    type="email"
                    id="correo"
                    name="correo"
                    maxlength="100"
                    required
                >

                <label for="usuario">Nombre de usuario:</label>
                <input
                    type="text"
                    id="usuario"
                    name="usuario"
                    maxlength="50"
                    required
                >

                <label for="telefono">Teléfono:</label>
                <input
                    type="tel"
                    id="telefono"
                    name="telefono"
                    minlength="10"
                    maxlength="10"
                    pattern="[0-9]{10}"
                    inputmode="numeric"
                    title="Ingresa exactamente 10 dígitos numéricos."
                    placeholder="Ej. 1234567890"
                    required
                >

                <label for="password">Contraseña:</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="8"
                    maxlength="64"
                    autocomplete="new-password"
                    required
                >

                <button type="submit" name="registrar_trabajador">
                    Registrar trabajador
                </button>

            </form>

        </section>

        <section class="tarjeta">

            <h2>Usuarios registrados</h2>

            <p>Consulta las cuentas y administra su estado.</p>

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Usuario</th>
                        <th>Teléfono</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Fecha de registro</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($resultado && mysqli_num_rows($resultado) > 0): ?>

                        <?php while ($fila = mysqli_fetch_assoc($resultado)): ?>

                            <tr>

                                <td>
                                    <?php echo (int) $fila["id"]; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($fila["nombre"] . " " . $fila["apellidos"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($fila["correo"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($fila["usuario"] ?? "No asignado"); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($fila["telefono"] ?? ""); ?>
                                </td>

                                <td>
                                    <span class="etiqueta-rol">
                                        <?php echo htmlspecialchars(ucfirst($fila["rol"])); ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($fila["estado"] === "activo"): ?>
                                        <span class="estado-activo">Activo</span>
                                    <?php else: ?>
                                        <span class="estado-inactivo">Inactivo</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($fila["fecha_registro"]); ?>
                                </td>

                                <td>

                                    <?php if ($fila["rol"] === "cliente" || $fila["rol"] === "trabajador"): ?>

                                        <form method="POST" action="">

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?php echo (int) $fila["id"]; ?>"
                                            >

                                            <?php if ($fila["estado"] === "activo"): ?>

                                                <input type="hidden" name="nuevo_estado" value="inactivo">

                                                <button type="submit" name="cambiar_estado">
                                                    Desactivar
                                                </button>

                                            <?php else: ?>

                                                <input type="hidden" name="nuevo_estado" value="activo">

                                                <button type="submit" name="cambiar_estado">
                                                    Activar
                                                </button>

                                            <?php endif; ?>

                                        </form>

                                    <?php else: ?>

                                        <span>Administrador</span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="9">No hay usuarios registrados.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>

        <p>
            <a href="dashboard.php">← Volver al panel principal</a>
        </p>

        <p>
            <a href="../cerrar_sesion.php">Cerrar sesión</a>
        </p>

    </main>

</body>
</html>
