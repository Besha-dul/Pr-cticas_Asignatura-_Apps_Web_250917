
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
    $_SESSION["mensaje_usuario"] = [
        "tipo" => "error",
        "texto" => "El ID del usuario no es válido."
    ];

    header("Location: usuarios.php");
    exit();
}

// Evitar eliminar la propia cuenta
if ($id == $_SESSION["id"]) {
    $_SESSION["mensaje_usuario"] = [
        "tipo" => "error",
        "texto" => "No puedes eliminar tu propia cuenta."
    ];

    header("Location: usuarios.php");
    exit();
}

// Eliminar usuario
$sql = "DELETE FROM usuarios WHERE id = ?";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {

    if (mysqli_stmt_affected_rows($stmt) > 0) {
        $_SESSION["mensaje_usuario"] = [
            "tipo" => "exito",
            "texto" => "El usuario se eliminó correctamente."
        ];
    } else {
        $_SESSION["mensaje_usuario"] = [
            "tipo" => "error",
            "texto" => "No se encontró el usuario que deseas eliminar."
        ];
    }

} else {
    $_SESSION["mensaje_usuario"] = [
        "tipo" => "error",
        "texto" => "Ocurrió un error al eliminar el usuario."
    ];
}

mysqli_stmt_close($stmt);
mysqli_close($conexion);

header("Location: usuarios.php");
exit();
?>
