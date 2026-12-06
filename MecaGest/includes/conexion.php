<?php
$servidor = "localhost";
$usuario = "root";
$password = "";
$base_datos = "mecagest";

$conexion = mysqli_connect(
    $servidor,
    $usuario,
    $password,
    $base_datos,
    3306
);

if (!$conexion) {
    die("Error de conexión: " . mysqli_connect_error());
}

mysqli_set_charset($conexion, "utf8mb4");
?>
