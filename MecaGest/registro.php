
<?php
require_once "includes/conexion.php";

$error = "";
$mensaje = "";

$nombre = "";
$apellidos = "";
$correo = "";
$telefono = "";

$errores = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Recibir los datos
    $nombre = trim($_POST["nombre"] ?? "");
    $apellidos = trim($_POST["apellidos"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmar_password = $_POST["confirmar_password"] ?? "";

    // Validar nombre
    if ($nombre === "") {
        $errores["nombre"] = "El nombre es obligatorio.";
    } elseif (
        mb_strlen($nombre, "UTF-8") < 2 ||
        mb_strlen($nombre, "UTF-8") > 50
    ) {
        $errores["nombre"] = "El nombre debe tener entre 2 y 50 caracteres.";
    } elseif (!preg_match("/^[\p{L}\p{M}]+(?:[ '\-][\p{L}\p{M}]+)*$/u", $nombre)) {
        $errores["nombre"] = "Solo se permiten letras, espacios y guiones.";
    }

    // Validar apellidos
    if ($apellidos === "") {
        $errores["apellidos"] = "Los apellidos son obligatorios.";
    } elseif (
        mb_strlen($apellidos, "UTF-8") < 2 ||
        mb_strlen($apellidos, "UTF-8") > 100
    ) {
        $errores["apellidos"] = "Los apellidos deben tener entre 2 y 100 caracteres.";
    } elseif (!preg_match("/^[\p{L}\p{M}]+(?:[ '\-][\p{L}\p{M}]+)*$/u", $apellidos)) {
        $errores["apellidos"] = "Solo se permiten letras, espacios y guiones.";
    }

    // Validar correo
    if ($correo === "") {
        $errores["correo"] = "El correo electrónico es obligatorio.";
    } elseif (
        strlen($correo) > 100 ||
        !filter_var($correo, FILTER_VALIDATE_EMAIL)
    ) {
        $errores["correo"] = "Ingresa un correo válido de máximo 100 caracteres.";
    }

    // Validar teléfono
    if ($telefono === "") {
        $errores["telefono"] = "El teléfono es obligatorio.";
    } elseif (!preg_match('/^[0-9]{10}$/', $telefono)) {
        $errores["telefono"] = "El teléfono debe tener exactamente 10 dígitos.";
    }

    // Validar contraseña
    if ($password === "") {
        $errores["password"] = "La contraseña es obligatoria.";
    } elseif (
        strlen($password) < 8 ||
        strlen($password) > 64 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[^A-Za-z0-9]/', $password)
    ) {
        $errores["password"] = "La contraseña no cumple todos los requisitos.";
    }

    // Confirmar contraseña
    if ($confirmar_password === "") {
        $errores["confirmar_password"] = "Debes confirmar tu contraseña.";
    } elseif ($password !== $confirmar_password) {
        $errores["confirmar_password"] = "Las contraseñas no coinciden.";
    }

    // Consultar correo duplicado si los datos son válidos
    if (empty($errores)) {

        $consulta = "SELECT id FROM usuarios WHERE correo = ?";
        $stmt = mysqli_prepare($conexion, $consulta);

        mysqli_stmt_bind_param($stmt, "s", $correo);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errores["correo"] = "Este correo electrónico ya está registrado.";
        }

        mysqli_stmt_close($stmt);
    }

    // Guardar cliente si no existen errores
    if (empty($errores)) {

        $password_segura = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $consulta = "INSERT INTO usuarios
            (nombre, apellidos, correo, telefono, password, rol, estado)
            VALUES (?, ?, ?, ?, ?, 'cliente', 'activo')";

        $stmt = mysqli_prepare($conexion, $consulta);

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "sssss",
                $nombre,
                $apellidos,
                $correo,
                $telefono,
                $password_segura
            );

            if (mysqli_stmt_execute($stmt)) {

                $mensaje = "¡Registro exitoso! Ya puedes iniciar sesión.";

                $nombre = "";
                $apellidos = "";
                $correo = "";
                $telefono = "";

            } else {

                error_log(mysqli_stmt_error($stmt));
                $error = "No fue posible completar el registro. Inténtalo nuevamente.";
            }

            mysqli_stmt_close($stmt);

        } else {

            error_log(mysqli_error($conexion));
            $error = "Ocurrió un error al preparar el registro.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registro de clientes - MecaGest</title>

    <link rel="stylesheet" href="css/estilos.css?v=7">

    <style>
        .campo-registro {
            margin-bottom: 18px;
        }

        .campo-registro label {
            display: block;
            margin-bottom: 7px;
            font-weight: 600;
        }

        .campo-registro input {
            width: 100%;
            box-sizing: border-box;
            border: 2px solid #ccc;
            border-radius: 7px;
            padding: 11px;
            outline: none;
            transition: border-color 0.2s;
        }

        .campo-registro input.valido {
            border-color: #16a34a;
        }

        .campo-registro input.invalido {
            border-color: #dc2626;
        }

        .mensaje-campo {
            display: block;
            font-size: 13px;
            margin-top: 5px;
            min-height: 17px;
        }

        .mensaje-campo.error {
            color: #dc2626;
        }

        .mensaje-campo.exito {
            color: #16a34a;
        }

        .requisitos-password {
            background: #f3f4f6;
            padding: 12px;
            border-radius: 8px;
            margin-top: 10px;
            font-size: 13px;
        }

        .requisito {
            margin: 6px 0;
            color: #dc2626;
        }

        .requisito.cumplido {
            color: #16a34a;
        }

        .mensaje-general {
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 15px;
        }

        .mensaje-general.error {
            background: #fee2e2;
            color: #991b1b;
        }

        .mensaje-general.exito {
            background: #dcfce7;
            color: #166534;
        }

        .boton-mostrar {
            margin-top: 8px;
            margin-bottom: 12px;
        }
    </style>
</head>

<body>

    <h1>Registro de clientes</h1>

    <?php if ($error !== ""): ?>
        <div class="mensaje-general error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <?php if ($mensaje !== ""): ?>
        <div class="mensaje-general exito">
            <?php echo htmlspecialchars($mensaje); ?>
            <p>
                <a href="login_cliente.php">Iniciar sesión</a>
            </p>
        </div>
    <?php endif; ?>

    <?php if (!empty($errores)): ?>
        <div class="mensaje-general error">
            No se pudo completar el registro. Revisa los campos marcados.
        </div>
    <?php endif; ?>

    <form method="POST" action="" id="formRegistro" novalidate>

        <!-- NOMBRE -->
        <div class="campo-registro">

            <label for="nombre">Nombre:</label>

            <input
                type="text"
                id="nombre"
                name="nombre"
                minlength="2"
                maxlength="50"
                value="<?php echo htmlspecialchars($nombre); ?>"
                autocomplete="given-name"
                required
            >

            <small id="error-nombre" class="mensaje-campo">
                Campo obligatorio. De 2 a 50 caracteres.
            </small>

        </div>

        <!-- APELLIDOS -->
        <div class="campo-registro">

            <label for="apellidos">Apellidos:</label>

            <input
                type="text"
                id="apellidos"
                name="apellidos"
                minlength="2"
                maxlength="100"
                value="<?php echo htmlspecialchars($apellidos); ?>"
                autocomplete="family-name"
                required
            >

            <small id="error-apellidos" class="mensaje-campo">
                Campo obligatorio. De 2 a 100 caracteres.
            </small>

        </div>

        <!-- CORREO -->
        <div class="campo-registro">

            <label for="correo">Correo electrónico:</label>

            <input
                type="email"
                id="correo"
                name="correo"
                maxlength="100"
                value="<?php echo htmlspecialchars($correo); ?>"
                autocomplete="email"
                required
            >

            <small id="error-correo" class="mensaje-campo">
                Ingresa un correo electrónico válido.
            </small>

        </div>

        <!-- TELEFONO -->
        <div class="campo-registro">

            <label for="telefono">Teléfono:</label>

            <input
                type="tel"
                id="telefono"
                name="telefono"
                minlength="10"
                maxlength="10"
                pattern="[0-9]{10}"
                inputmode="numeric"
                value="<?php echo htmlspecialchars($telefono); ?>"
                autocomplete="tel"
                required
            >

            <small id="error-telefono" class="mensaje-campo">
                Debe contener exactamente 10 dígitos.
            </small>

        </div>

        <!-- CONTRASEÑA -->
        <div class="campo-registro">

            <label for="password">Contraseña:</label>

            <input
                type="password"
                id="password"
                name="password"
                minlength="8"
                maxlength="64"
                autocomplete="new-password"
                required
            >

            <div class="requisitos-password">

                <strong>Tu contraseña debe contener:</strong>

                <p id="req-longitud" class="requisito">
                    ✗ Entre 8 y 64 caracteres.
                </p>

                <p id="req-mayuscula" class="requisito">
                    ✗ Al menos una letra mayúscula.
                </p>

                <p id="req-minuscula" class="requisito">
                    ✗ Al menos una letra minúscula.
                </p>

                <p id="req-numero" class="requisito">
                    ✗ Al menos un número.
                </p>

                <p id="req-especial" class="requisito">
                    ✗ Al menos un carácter especial.
                </p>

            </div>

            <small id="error-password" class="mensaje-campo">
                La contraseña debe cumplir todos los requisitos.
            </small>

        </div>

        <!-- CONFIRMAR CONTRASEÑA -->
        <div class="campo-registro">

            <label for="confirmar_password">
                Confirmar contraseña:
            </label>

            <input
                type="password"
                id="confirmar_password"
                name="confirmar_password"
                minlength="8"
                maxlength="64"
                autocomplete="new-password"
                required
            >

            <small id="error-confirmar" class="mensaje-campo">
                Escribe nuevamente tu contraseña.
            </small>

        </div>

        <button type="button" class="boton-mostrar" id="botonMostrar">
            Mostrar contraseñas
        </button>

        <button type="submit">
            Registrarme
        </button>

    </form>

    <p>
        <a href="login_cliente.php">
            Volver al acceso de clientes
        </a>
    </p>

    <script>

        const formulario = document.getElementById("formRegistro");

        const nombre = document.getElementById("nombre");
        const apellidos = document.getElementById("apellidos");
        const correo = document.getElementById("correo");
        const telefono = document.getElementById("telefono");
        const password = document.getElementById("password");
        const confirmar = document.getElementById("confirmar_password");

        // Función para mostrar el estado de cada campo
        function mostrarEstado(campo, mensaje, valido, texto) {

            campo.classList.remove("valido", "invalido");
            mensaje.classList.remove("error", "exito");

            if (campo.value === "") {

                campo.classList.add("invalido");
                mensaje.classList.add("error");

            } else if (valido) {

                campo.classList.add("valido");
                mensaje.classList.add("exito");

            } else {

                campo.classList.add("invalido");
                mensaje.classList.add("error");

            }

            mensaje.textContent = texto;
        }

        // Validar nombre
        function validarNombre() {

            const valor = nombre.value.trim();

            const valido =
                valor.length >= 2 &&
                valor.length <= 50 &&
                /^[\p{L}\p{M}]+(?:[ '\-][\p{L}\p{M}]+)*$/u.test(valor);

            let texto = "Nombre válido.";

            if (valor === "") {
                texto = "El nombre es obligatorio.";
            } else if (valor.length < 2 || valor.length > 50) {
                texto = "Debe tener entre 2 y 50 caracteres.";
            } else if (!valido) {
                texto = "Solo se permiten letras, espacios y guiones.";
            }

            mostrarEstado(
                nombre,
                document.getElementById("error-nombre"),
                valido,
                texto
            );

            return valido;
        }

        // Validar apellidos
        function validarApellidos() {

            const valor = apellidos.value.trim();

            const valido =
                valor.length >= 2 &&
                valor.length <= 100 &&
                /^[\p{L}\p{M}]+(?:[ '\-][\p{L}\p{M}]+)*$/u.test(valor);

            let texto = "Apellidos válidos.";

            if (valor === "") {
                texto = "Los apellidos son obligatorios.";
            } else if (valor.length < 2 || valor.length > 100) {
                texto = "Debe tener entre 2 y 100 caracteres.";
            } else if (!valido) {
                texto = "Solo se permiten letras, espacios y guiones.";
            }

            mostrarEstado(
                apellidos,
                document.getElementById("error-apellidos"),
                valido,
                texto
            );

            return valido;
        }

        // Validar correo
        function validarCorreo() {

            const valor = correo.value.trim();

            const valido =
                valor.length <= 100 &&
                /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valor);

            let texto = "Correo válido.";

            if (valor === "") {
                texto = "El correo electrónico es obligatorio.";
            } else if (!valido) {
                texto = "Ingresa un correo válido de máximo 100 caracteres.";
            }

            mostrarEstado(
                correo,
                document.getElementById("error-correo"),
                valido,
                texto
            );

            return valido;
        }

        // Validar teléfono
        function validarTelefono() {

            const valor = telefono.value;

            const valido = /^[0-9]{10}$/.test(valor);

            let texto = "Teléfono válido.";

            if (valor === "") {
                texto = "El teléfono es obligatorio.";
            } else if (!valido) {
                texto = "Debe contener exactamente 10 dígitos numéricos.";
            }

            mostrarEstado(
                telefono,
                document.getElementById("error-telefono"),
                valido,
                texto
            );

            return valido;
        }

        // Validar requisitos de contraseña
        function validarPassword() {

            const valor = password.value;

            const requisitos = {
                longitud: valor.length >= 8 && valor.length <= 64,
                mayuscula: /[A-Z]/.test(valor),
                minuscula: /[a-z]/.test(valor),
                numero: /[0-9]/.test(valor),
                especial: /[^A-Za-z0-9]/.test(valor)
            };

            const elementos = {
                longitud: "req-longitud",
                mayuscula: "req-mayuscula",
                minuscula: "req-minuscula",
                numero: "req-numero",
                especial: "req-especial"
            };

            const textos = {
                longitud: "Entre 8 y 64 caracteres.",
                mayuscula: "Al menos una letra mayúscula.",
                minuscula: "Al menos una letra minúscula.",
                numero: "Al menos un número.",
                especial: "Al menos un carácter especial."
            };

            for (const regla in requisitos) {

                const elemento = document.getElementById(elementos[regla]);

                elemento.classList.toggle(
                    "cumplido",
                    requisitos[regla]
                );

                elemento.textContent =
                    (requisitos[regla] ? "✓ " : "✗ ") + textos[regla];
            }

            const valido = Object.values(requisitos).every(Boolean);

            let texto = "Contraseña válida.";

            if (valor === "") {
                texto = "La contraseña es obligatoria.";
            } else if (!valido) {
                texto = "Completa todos los requisitos de contraseña.";
            }

            mostrarEstado(
                password,
                document.getElementById("error-password"),
                valido,
                texto
            );

            return valido;
        }

        // Validar confirmación
        function validarConfirmacion() {

            const valor = confirmar.value;

            const valido =
                valor !== "" &&
                valor === password.value &&
                validarPasswordSinMensajes();

            let texto = "Las contraseñas coinciden.";

            if (valor === "") {
                texto = "Debes confirmar tu contraseña.";
            } else if (!valido) {
                texto = "Las contraseñas no coinciden o la contraseña no es válida.";
            }

            mostrarEstado(
                confirmar,
                document.getElementById("error-confirmar"),
                valido,
                texto
            );

            return valido;
        }

        // Comprobar contraseña sin modificar sus mensajes
        function validarPasswordSinMensajes() {

            const valor = password.value;

            return (
                valor.length >= 8 &&
                valor.length <= 64 &&
                /[A-Z]/.test(valor) &&
                /[a-z]/.test(valor) &&
                /[0-9]/.test(valor) &&
                /[^A-Za-z0-9]/.test(valor)
            );
        }

        // Validar mientras se escribe
        nombre.addEventListener("input", validarNombre);
        apellidos.addEventListener("input", validarApellidos);
        correo.addEventListener("input", validarCorreo);
        telefono.addEventListener("input", validarTelefono);

        password.addEventListener("input", function() {
            validarPassword();
            if (confirmar.value !== "") {
                validarConfirmacion();
            }
        });

        confirmar.addEventListener("input", validarConfirmacion);

        // Mostrar u ocultar contraseñas
        document.getElementById("botonMostrar").addEventListener("click", function() {

            const mostrar = password.type === "password";

            password.type = mostrar ? "text" : "password";
            confirmar.type = mostrar ? "text" : "password";

            this.textContent = mostrar
                ? "Ocultar contraseñas"
                : "Mostrar contraseñas";
        });

        // Validar todo antes de enviar
        formulario.addEventListener("submit", function(evento) {

            const resultados = [
                validarNombre(),
                validarApellidos(),
                validarCorreo(),
                validarTelefono(),
                validarPassword(),
                validarConfirmacion()
            ];

            const todoValido = resultados.every(Boolean);

            if (!todoValido) {
                evento.preventDefault();

                const primerInvalido = formulario.querySelector(".invalido");

                if (primerInvalido) {
                    primerInvalido.focus();
                }
            }
        });

        // Mostrar errores devueltos por PHP después de enviar
        <?php foreach ($errores as $campo => $texto): ?>
            mostrarEstado(
                document.getElementById(
                    <?php echo json_encode(
                        $campo === "confirmar_password"
                            ? "confirmar_password"
                            : $campo
                    ); ?>
                ),
                document.getElementById(
                    <?php echo json_encode(
                        $campo === "confirmar_password"
                            ? "error-confirmar"
                            : "error-" . $campo
                    ); ?>
                ),
                false,
                <?php echo json_encode($texto); ?>
            );
        <?php endforeach; ?>

    </script>

</body>
</html>
