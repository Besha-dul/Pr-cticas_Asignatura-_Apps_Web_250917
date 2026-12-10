<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function verificarSesion(): void {
    if (!isset($_SESSION["id"])) {
        header("Location: ../index.php");
        exit();
    }
}

function verificarRol(string $rolPermitido): void {
    verificarSesion();

    if (!isset($_SESSION["rol"]) || $_SESSION["rol"] !== $rolPermitido) {
        header("Location: ../index.php");
        exit();
    }
}
?>
