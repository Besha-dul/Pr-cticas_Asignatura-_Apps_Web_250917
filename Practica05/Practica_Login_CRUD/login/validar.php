
<?php
session_start();

require "conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit();
}

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

// Buscar usuario
$sql = "SELECT id, nombre, password
        FROM usuarios
        WHERE email = ? AND status = 1";

$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);

$resultado = mysqli_stmt_get_result($stmt);

if ($usuario = mysqli_fetch_assoc($resultado)) {

    if (password_verify($password, $usuario["password"])) {

        session_regenerate_id(true);

        $_SESSION["id"] = $usuario["id"];
        $_SESSION["nombre"] = $usuario["nombre"];

        header("Location: dashboard.php");
        exit();

    } else {
        $_SESSION["error_login"] = "La contraseña es incorrecta.";
    }

} else {
    $_SESSION["error_login"] = "El correo no existe o el usuario está inactivo.";
}

mysqli_stmt_close($stmt);
mysqli_close($conexion);

header("Location: index.php");
exit();
?>
