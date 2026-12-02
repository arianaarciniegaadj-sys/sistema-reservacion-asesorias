<?php

require_once "conexion.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION["usuario"])) {
    header("Location: index.php");
    exit;
}

$mensaje = "";
$tipo_mensaje = "danger";

$nombre = "";
$matricula = "";
$correo = "";
$id_carrera = 0;

/* Obtener las carreras */

$carreras = $conexion->query(
    "SELECT id_carrera, nombre
     FROM carreras
     ORDER BY nombre"
);

/* Procesar el registro */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombre"] ?? "");
    $matricula = trim($_POST["matricula"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $id_carrera = (int) ($_POST["id_carrera"] ?? 0);

    $password = $_POST["password"] ?? "";
    $confirmar_password = $_POST["confirmar_password"] ?? "";

    if (
        $nombre === "" ||
        $matricula === "" ||
        $correo === "" ||
        $id_carrera <= 0 ||
        $password === "" ||
        $confirmar_password === ""
    ) {

        $mensaje = "Completa todos los campos.";

    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {

        $mensaje = "Ingresa un correo electrónico válido.";

    } elseif (
        strlen($password) < 8 ||
        strlen($password) > 72
    ) {

        $mensaje = "La contraseña debe tener entre 8 y 72 caracteres.";

    } elseif ($password !== $confirmar_password) {

        $mensaje = "Las contraseñas no coinciden.";

    } else {

        /* Comprobar que la carrera exista */

        $stmt = $conexion->prepare(
            "SELECT id_carrera
             FROM carreras
             WHERE id_carrera = ?"
        );

        $stmt->bind_param("i", $id_carrera);
        $stmt->execute();

        $carrera_valida = $stmt->get_result()->num_rows > 0;

        $stmt->close();

        if (!$carrera_valida) {

            $mensaje = "Selecciona una carrera válida.";

        } else {

            /* Comprobar matrícula y correo duplicados */

            $stmt = $conexion->prepare(
                "SELECT id_usuario
                 FROM usuarios
                 WHERE matricula = ? OR correo = ?
                 LIMIT 1"
            );

            $stmt->bind_param("ss", $matricula, $correo);
            $stmt->execute();

            $duplicado = $stmt->get_result()->num_rows > 0;

            $stmt->close();

            if ($duplicado) {

                $mensaje = "La matrícula o el correo ya están registrados.";

            } else {

                /* Generar hash seguro */

                $hash = password_hash($password, PASSWORD_DEFAULT);

                $rol = "alumno";

                $stmt = $conexion->prepare(
                    "INSERT INTO usuarios
                        (nombre, matricula, correo, `contraseña`, rol, id_carrera)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "sssssi",
                    $nombre,
                    $matricula,
                    $correo,
                    $hash,
                    $rol,
                    $id_carrera
                );

                if ($stmt->execute()) {

                    $mensaje = "Tu cuenta se creó correctamente. Ya puedes iniciar sesión.";
                    $tipo_mensaje = "success";

                    $nombre = "";
                    $matricula = "";
                    $correo = "";
                    $id_carrera = 0;

                } else {

                    $mensaje = "No fue posible registrar la cuenta.";

                }

                $stmt->close();
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registro de alumnos | Asesorías UTTT</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>
        body {
            background: #f5f7fb;
        }

        .registro-card {
            max-width: 650px;
            margin: 45px auto;
            border: 0;
            border-radius: 14px;
        }
    </style>

</head>

<body>

    <nav class="navbar navbar-dark bg-dark">

        <div class="container">

            <a class="navbar-brand" href="index.php">
                Asesorías UTTT
            </a>

            <a class="btn btn-outline-light" href="login.php">
                Iniciar sesión
            </a>

        </div>

    </nav>


    <main class="container">

        <div class="card shadow-sm registro-card">

            <div class="card-header bg-primary text-white p-4">

                <h1 class="h4 mb-1">
                    Crear cuenta de alumno
                </h1>

                <p class="mb-0">
                    Regístrate para utilizar el sistema de asesorías.
                </p>

            </div>


            <div class="card-body p-4">

                <?php if ($mensaje !== "") { ?>

                    <div class="alert alert-<?= $tipo_mensaje ?>">

                        <?= htmlspecialchars($mensaje) ?>

                        <?php if ($tipo_mensaje === "success") { ?>

                            <div class="mt-2">

                                <a href="login.php" class="alert-link">
                                    Ir al inicio de sesión
                                </a>

                            </div>

                        <?php } ?>

                    </div>

                <?php } ?>


                <form method="POST" action="registro.php">

                    <div class="mb-3">

                        <label for="nombre" class="form-label">
                            Nombre completo
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="nombre"
                            name="nombre"
                            maxlength="100"
                            autocomplete="name"
                            value="<?= htmlspecialchars($nombre) ?>"
                            required
                        >

                    </div>


                    <div class="mb-3">

                        <label for="matricula" class="form-label">
                            Matrícula
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="matricula"
                            name="matricula"
                            maxlength="20"
                            autocomplete="username"
                            value="<?= htmlspecialchars($matricula) ?>"
                            required
                        >

                    </div>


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
                            autocomplete="email"
                            value="<?= htmlspecialchars($correo) ?>"
                            required
                        >

                    </div>


                    <div class="mb-3">

                        <label for="id_carrera" class="form-label">
                            Carrera
                        </label>

                        <select
                            class="form-select"
                            id="id_carrera"
                            name="id_carrera"
                            required
                        >

                            <option value="">
                                Selecciona tu carrera
                            </option>

                            <?php while ($carrera = $carreras->fetch_assoc()) { ?>

                                <option
                                    value="<?= (int) $carrera["id_carrera"] ?>"
                                    <?= $id_carrera === (int) $carrera["id_carrera"] ? "selected" : "" ?>
                                >
                                    <?= htmlspecialchars($carrera["nombre"]) ?>
                                </option>

                            <?php } ?>

                        </select>

                    </div>


                    <div class="mb-3">

                        <label for="password" class="form-label">
                            Contraseña
                        </label>

                        <input
                            type="password"
                            class="form-control"
                            id="password"
                            name="password"
                            minlength="8"
                            maxlength="72"
                            autocomplete="new-password"
                            required
                        >

                        <div class="form-text">
                            Utiliza al menos 8 caracteres.
                        </div>

                    </div>


                    <div class="mb-4">

                        <label for="confirmar_password" class="form-label">
                            Confirmar contraseña
                        </label>

                        <input
                            type="password"
                            class="form-control"
                            id="confirmar_password"
                            name="confirmar_password"
                            minlength="8"
                            maxlength="72"
                            autocomplete="new-password"
                            required
                        >

                    </div>


                    <button type="submit" class="btn btn-primary w-100">
                        Crear cuenta
                    </button>

                </form>


                <p class="text-center mt-4 mb-0">

                    ¿Ya tienes cuenta?

                    <a href="login.php">
                        Inicia sesión
                    </a>

                </p>

            </div>

        </div>

    </main>


    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>