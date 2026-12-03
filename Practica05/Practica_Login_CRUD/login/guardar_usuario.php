
<?php
session_start();
require "conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: registro.php");
    exit();
}

$nombre = trim($_POST["nombre"] ?? "");
$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";
$confirmar = $_POST["confirmar"] ?? "";

// Validar campos
if (empty($nombre) || empty($email) || empty($password) || empty($confirmar)) {
    $_SESSION["error_registro"] = "Todos los campos son obligatorios.";
    header("Location: registro.php");
    exit();
}

// Validar correo
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION["error_registro"] = "El correo no es válido.";
    header("Location: registro.php");
    exit();
}

// Confirmar contraseña
if ($password !== $confirmar) {
    $_SESSION["error_registro"] = "Las contraseñas no coinciden.";
    header("Location: registro.php");
    exit();
}

// Comprobar si el correo ya existe
$sql = "SELECT id FROM usuarios WHERE email = ?";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);

if (mysqli_stmt_num_rows($stmt) > 0) {
    mysqli_stmt_close($stmt);
    mysqli_close($conexion);

    $_SESSION["error_registro"] = "Este correo ya está registrado.";
    header("Location: registro.php");
    exit();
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
    $_SESSION["exito_registro"] = "¡Tu cuenta se creó correctamente! Ya puedes iniciar sesión.";
} else {
    $_SESSION["error_registro"] = "Ocurrió un error al registrar el usuario.";
}

mysqli_stmt_close($stmt);
mysqli_close($conexion);

header("Location: registro.php");
exit();
?>
