<?php
session_start();

if (!isset($_SESSION["id"])) {
    header("Location: index.php");
    exit();
}

require "conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: usuarios.php");
    exit();
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id) {
    die("ID de usuario no válido.");
}

// Evitar desactivar la propia cuenta
if ($id == $_SESSION["id"]) {
    die("No puedes cambiar el estado de tu propia cuenta.");
}

$sql = "UPDATE usuarios
        SET status = IF(status = 1, 0, 1)
        WHERE id = ? AND status IN (0, 1)";

$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

mysqli_stmt_close($stmt);
mysqli_close($conexion);

header("Location: usuarios.php");
exit();
?>
