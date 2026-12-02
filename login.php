
<?php
require_once "conexion.php";
require_once "auth.php";

// Redirigir si ya existe una sesión activa
if (usuarioAutenticado()) {

    switch (obtenerRol()) {

        case "admin":
            header("Location: panel_admin.php");
            break;

        case "asesor":
            header("Location: panel_asesor.php");
            break;

        case "alumno":
        default:
            header("Location: index.php");
            break;
    }

    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $correo = trim($_POST["correo"] ?? "");
    $password = $_POST["password"] ?? "";

    if (empty($correo) || empty($password)) {

        $error = "Ingresa tu correo y contraseña.";

    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {

        $error = "Ingresa un correo electrónico válido.";

    } else {

        $sql = "SELECT
                    id_usuario,
                    nombre,
                    matricula,
                    correo,
                    `contraseña`,
                    rol,
                    id_carrera
                FROM usuarios
                WHERE correo = ?
                LIMIT 1";

        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("s", $correo);
        $stmt->execute();

        $resultado = $stmt->get_result();

        if ($resultado && $resultado->num_rows === 1) {

            $usuario = $resultado->fetch_assoc();
            $passwordGuardada = $usuario["contraseña"];

            // Verificar contraseña cifrada
            $passwordCorrecta = password_verify(
                $password,
                $passwordGuardada
            );

            // Compatibilidad con contraseñas antiguas en texto plano
            if (
                !$passwordCorrecta &&
                hash_equals((string)$passwordGuardada, (string)$password)
            ) {

                $passwordCorrecta = true;

                // Convertir contraseña antigua a hash seguro
                $nuevoHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $actualizar = $conexion->prepare(
                    "UPDATE usuarios
                     SET `contraseña` = ?
                     WHERE id_usuario = ?"
                );

                $actualizar->bind_param(
                    "si",
                    $nuevoHash,
                    $usuario["id_usuario"]
                );

                $actualizar->execute();
                $actualizar->close();
            }

            if ($passwordCorrecta) {

                // Validar que el rol sea reconocido
                $rolesPermitidos = ["alumno", "asesor", "admin"];

                if (!in_array($usuario["rol"], $rolesPermitidos, true)) {

                    $error = "La cuenta tiene un rol no válido.";

                } else {

                    // Renovar identificador de sesión
                    session_regenerate_id(true);

                    // Guardar información del usuario
                    $_SESSION["usuario"] = [
                        "id_usuario" => $usuario["id_usuario"],
                        "nombre" => $usuario["nombre"],
                        "matricula" => $usuario["matricula"],
                        "correo" => $usuario["correo"],
                        "rol" => $usuario["rol"],
                        "id_carrera" => $usuario["id_carrera"]
                    ];

                    $stmt->close();

                    // Redireccionar según el rol
                    switch ($usuario["rol"]) {

                        case "admin":
                            header("Location: panel_admin.php");
                            break;

                        case "asesor":
                            header("Location: panel_asesor.php");
                            break;

                        case "alumno":
                        default:
                            header("Location: index.php");
                            break;
                    }

                    exit;
                }

            } else {

                $error = "El correo o la contraseña son incorrectos.";
            }

        } else {

            $error = "El correo o la contraseña son incorrectos.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Iniciar sesión | Sistema de Asesorías</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>
        body {
            background: #f4f6f9;
        }

        .navbar {
            background: #0d6efd;
        }

        .login-container {
            min-height: calc(100vh - 56px);
            display: flex;
            align-items: center;
            padding-top: 40px;
            padding-bottom: 40px;
        }

        .login-card {
            border: none;
            border-radius: 15px;
            overflow: hidden;
        }

        .login-card .card-body {
            padding: 40px;
        }

        .login-title {
            font-weight: 700;
        }

        .form-control {
            padding: 11px;
        }

        .btn-login {
            padding: 11px;
            font-weight: 600;
        }
    </style>

</head>

<body>

<!-- Navegación -->
<nav class="navbar navbar-expand-lg navbar-dark">

    <div class="container">

        <a class="navbar-brand fw-bold" href="index.php">
            Sistema de Asesorías
        </a>

        <div class="ms-auto">

            <a href="index.php" class="btn btn-outline-light btn-sm">
                Inicio
            </a>

            <a href="registro.php" class="btn btn-light btn-sm">
                Registrarse
            </a>

        </div>

    </div>

</nav>

<!-- Formulario de inicio de sesión -->
<main class="container login-container">

    <div class="row justify-content-center w-100">

        <div class="col-md-6 col-lg-5">

            <div class="card login-card shadow-sm">

                <div class="card-body">

                    <h2 class="text-center login-title mb-2">
                        Iniciar sesión
                    </h2>

                    <p class="text-center text-muted mb-4">
                        Ingresa tus datos para acceder al sistema.
                    </p>

                    <?php if (!empty($error)): ?>

                        <div class="alert alert-danger" role="alert">
                            <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                        </div>

                    <?php endif; ?>

                    <form method="POST" action="login.php">

                        <div class="mb-3">

                            <label for="correo" class="form-label">
                                Correo electrónico
                            </label>

                            <input
                                type="email"
                                class="form-control"
                                id="correo"
                                name="correo"
                                maxlength="100"
                                value="<?= htmlspecialchars($_POST["correo"] ?? "", ENT_QUOTES, "UTF-8") ?>"
                                placeholder="ejemplo@correo.com"
                                required
                                autocomplete="email"
                            >

                        </div>

                        <div class="mb-4">

                            <label for="password" class="form-label">
                                Contraseña
                            </label>

                            <input
                                type="password"
                                class="form-control"
                                id="password"
                                name="password"
                                placeholder="Ingresa tu contraseña"
                                required
                                autocomplete="current-password"
                            >

                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary btn-login w-100"
                        >
                            Entrar
                        </button>

                    </form>

                    <div class="text-center mt-4">

                        <p class="mb-0">
                            ¿No tienes una cuenta?
                            <a href="registro.php" class="text-decoration-none">
                                Regístrate aquí
                            </a>
                        </p>

                    </div>

                </div>

            </div>

            <p class="text-center text-muted small mt-3">
                Sistema de Reservación de Asesorías
            </p>

        </div>

    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
