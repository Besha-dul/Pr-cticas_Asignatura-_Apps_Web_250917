<?php
session_start();

if (!isset($_SESSION["id"])) {
    header("Location: index.php");
    exit();
}

require "conexion.php";

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
$nombre = trim($_POST["nombre"] ?? "");
$email = trim($_POST["email"] ?? "");

if (!$id || empty($nombre) || empty($email)) {
    die("Todos los campos son obligatorios.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("El correo electrónico no es válido.");
}

// Comprobar si el correo pertenece a otro usuario
$sql = "SELECT id FROM usuarios WHERE email = ? AND id != ?";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "si", $email, $id);
mysqli_stmt_execute($stmt);

$resultado = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($resultado) > 0) {
    die("Ese correo ya está registrado por otro usuario.");
}

mysqli_stmt_close($stmt);

// Actualizar usuario
$sql = "UPDATE usuarios SET nombre = ?, email = ? WHERE id = ?";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "ssi", $nombre, $email, $id);

if (mysqli_stmt_execute($stmt)) {
    header("Location: usuarios.php");
    exit();
} else {
    echo "Error al actualizar el usuario.";
}

mysqli_stmt_close($stmt);
mysqli_close($conexion);
?>
