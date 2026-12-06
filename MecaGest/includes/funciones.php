<?php
session_start();

// Verificar que el usuario haya iniciado sesión
function verificarSesion() {
    if (!isset($_SESSION["id"])) {
        header("Location: ../login.php");
        exit();
    }
}

// Verificar el rol del usuario
function verificarRol($rolPermitido) {
    verificarSesion();

    if ($_SESSION["rol"] !== $rolPermitido) {
        header("Location: ../index.php");
        exit();
    }
}
?>