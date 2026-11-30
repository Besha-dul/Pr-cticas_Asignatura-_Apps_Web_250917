<?php
require "conexion.php";

$nombre = trim($_POST["nombre"]);
$email = trim($_POST["email"]);
$password = $_POST["password"];
$confirmar = $_POST["confirmar"];

// Validar campos
if (empty($nombre) || empty($email) || empty($password)) {
    die("Todos los campos son obligatorios.");
}

// Validar correo
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("El correo no es válido.");
}

// Confirmar contraseña
if ($password !== $confirmar) {
    die("Las contraseñas no coinciden.");
}

// Comprobar si el correo ya existe
$sql = "SELECT id FROM usuarios WHERE email = ?";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);

if (mysqli_stmt_num_rows($stmt) > 0) {
    die("Este correo ya está registrado.");
}

mysqli_stmt_close($stmt);

// Encriptar contraseña
$password_segura = password_hash($password, PASSWORD_DEFAULT);

// Guardar usuario
$sql = "INSERT INTO usuarios (nombre, email, password)
        VALUES (?, ?, ?)";

$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "sss", $nombre, $email, $password_segura);

if (mysqli_stmt_execute($stmt)) {
    echo "¡Usuario registrado correctamente!";
    echo "<br><a href='index.php'>Iniciar sesión</a>";
} else {
    echo "Error al registrar el usuario.";
}

mysqli_stmt_close($stmt);
mysqli_close($conexion);
?>
