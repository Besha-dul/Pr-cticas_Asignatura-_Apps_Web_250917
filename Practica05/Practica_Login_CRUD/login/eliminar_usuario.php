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

// Evitar eliminar la propia cuenta
if ($id == $_SESSION["id"]) {
    die("No puedes eliminar tu propia cuenta.");
}

// Eliminar usuario
$sql = "DELETE FROM usuarios WHERE id = ?";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    mysqli_close($conexion);

    header("Location: usuarios.php");
    exit();
} else {
    echo "Error al eliminar el usuario.";
}

mysqli_stmt_close($stmt);
mysqli_close($conexion);
?>
