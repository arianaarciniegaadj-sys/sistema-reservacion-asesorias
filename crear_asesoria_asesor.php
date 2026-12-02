
<?php
require_once "conexion.php";
require_once "auth.php";

requerirRol("asesor");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function escapar($valor) {
    return htmlspecialchars((string)($valor ?? ""), ENT_QUOTES, "UTF-8");
}

$correo = $_SESSION["usuario"]["correo"] ?? "";
$mensaje = "";
$tipoMensaje = "danger";

// Token CSRF
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Obtener el registro del asesor
$sqlAsesor = "SELECT id_asesor, nombre
              FROM asesores
              WHERE correo = ?
              LIMIT 1";

$stmt = $conexion->prepare($sqlAsesor);
$stmt->bind_param("s", $correo);
$stmt->execute();
$asesor = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$asesor) {
    die("No se encontró tu registro como asesor. Contacta al administrador.");
}

$idAsesor = (int)$asesor["id_asesor"];

// Comprobar si id_aula permite valores NULL
$sqlColumna = "SELECT IS_NULLABLE
               FROM information_schema.COLUMNS
               WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'asesorias'
               AND COLUMN_NAME = 'id_aula'";

$resultadoColumna = $conexion->query($sqlColumna);
$columnaAula = $resultadoColumna->fetch_assoc();

if (!$columnaAula) {
    die("No se pudo verificar la estructura de la columna id_aula.");
}

$aulaPermiteNull = ($columnaAula["IS_NULLABLE"] === "YES");

// Procesar formulario
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    try {

        $token = $_POST["csrf_token"] ?? "";

        if (!hash_equals($_SESSION["csrf_token"], $token)) {
            throw new Exception("La solicitud no es válida. Actualiza la página.");
        }

        $idMateria = filter_input(INPUT_POST, "id_materia", FILTER_VALIDATE_INT);
        $idModalidad = filter_input(INPUT_POST, "id_modalidad", FILTER_VALIDATE_INT);
        $idHorario = filter_input(INPUT_POST, "id_horario", FILTER_VALIDATE_INT);
        $fecha = trim($_POST["fecha"] ?? "");
        $cupo = filter_input(INPUT_POST, "cupo", FILTER_VALIDATE_INT);

        $idAula = null;
        $aulaRecibida = trim($_POST["id_aula"] ?? "");

        if ($aulaRecibida !== "") {
            $idAula = filter_var($aulaRecibida, FILTER_VALIDATE_INT);

            if (!$idAula || $idAula < 1) {
                throw new Exception("Selecciona un aula válida.");
            }
        }

        if (!$idMateria || !$idModalidad || !$idHorario || !$cupo) {
            throw new Exception("Completa todos los campos obligatorios.");
        }

        if ($cupo < 1) {
            throw new Exception("El cupo debe ser mayor que cero.");
        }

        if (!$aulaPermiteNull && !$idAula) {
            throw new Exception("Debes seleccionar un aula.");
        }

        // Validar fecha
        $fechaObjeto = DateTime::createFromFormat("!Y-m-d", $fecha);
        $erroresFecha = DateTime::getLastErrors();

        if (
            !$fechaObjeto ||
            $fechaObjeto->format("Y-m-d") !== $fecha ||
            ($erroresFecha !== false &&
                ($erroresFecha["warning_count"] > 0 || $erroresFecha["error_count"] > 0))
        ) {
            throw new Exception("La fecha seleccionada no es válida.");
        }

        if ($fecha < date("Y-m-d")) {
            throw new Exception("No puedes programar asesorías en fechas pasadas.");
        }

        // Verificar materia
        $stmt = $conexion->prepare(
            "SELECT id_materia FROM materias WHERE id_materia = ?"
        );
        $stmt->bind_param("i", $idMateria);
        $stmt->execute();
        $materiaExiste = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if (!$materiaExiste) {
            throw new Exception("La materia seleccionada no existe.");
        }

        // Verificar modalidad
        $stmt = $conexion->prepare(
            "SELECT id_modalidad FROM modalidades WHERE id_modalidad = ?"
        );
        $stmt->bind_param("i", $idModalidad);
        $stmt->execute();
        $modalidadExiste = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if (!$modalidadExiste) {
            throw new Exception("La modalidad seleccionada no existe.");
        }

        // Verificar horario
        $stmt = $conexion->prepare(
            "SELECT id_horario FROM horarios WHERE id_horario = ?"
        );
        $stmt->bind_param("i", $idHorario);
        $stmt->execute();
        $horarioExiste = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if (!$horarioExiste) {
            throw new Exception("El horario seleccionado no existe.");
        }

        // Verificar aula y capacidad
        if ($idAula !== null) {

            $stmt = $conexion->prepare(
                "SELECT capacidad FROM aulas WHERE id_aula = ?"
            );
            $stmt->bind_param("i", $idAula);
            $stmt->execute();
            $aula = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$aula) {
                throw new Exception("El aula seleccionada no existe.");
            }

            if ($cupo > (int)$aula["capacidad"]) {
                throw new Exception(
                    "El cupo no puede superar la capacidad del aula (" .
                    (int)$aula["capacidad"] . " lugares)."
                );
            }
        }

        // Insertar asesoría asignándola al asesor de la sesión
        $sqlInsertar = "INSERT INTO asesorias
                        (id_asesor, id_materia, id_modalidad,
                         id_horario, id_aula, fecha, cupo)
                        VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conexion->prepare($sqlInsertar);

        $stmt->bind_param(
            "iiiiisi",
            $idAsesor,
            $idMateria,
            $idModalidad,
            $idHorario,
            $idAula,
            $fecha,
            $cupo
        );

        $stmt->execute();
        $stmt->close();

        $mensaje = "La asesoría se creó correctamente.";
        $tipoMensaje = "success";

    } catch (mysqli_sql_exception $e) {

        $mensaje = "No fue posible guardar la asesoría. Verifica los datos e inténtalo nuevamente.";
        $tipoMensaje = "danger";

    } catch (Exception $e) {

        $mensaje = $e->getMessage();
        $tipoMensaje = "danger";
    }
}

// Obtener catálogos
$materias = $conexion->query(
    "SELECT id_materia, nombre FROM materias ORDER BY nombre"
);

$modalidades = $conexion->query(
    "SELECT id_modalidad, nombre FROM modalidades ORDER BY nombre"
);

$horarios = $conexion->query(
    "SELECT id_horario, hora_inicio, hora_fin
     FROM horarios
     ORDER BY hora_inicio"
);

$aulas = $conexion->query(
    "SELECT id_aula, nombre, edificio, capacidad
     FROM aulas
     ORDER BY edificio, nombre"
);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Crear asesoría | Sistema de Asesorías</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
        }

        .navbar {
            background: #212529;
        }

        .contenedor {
            max-width: 850px;
            padding-top: 40px;
            padding-bottom: 50px;
        }

        .tarjeta {
            border: none;
            border-radius: 14px;
            box-shadow: 0 2px 12px rgba(0,0,0,.06);
        }
    </style>
</head>

<body>

<nav class="navbar navbar-dark">
    <div class="container">

        <a href="panel_asesor.php" class="navbar-brand fw-bold">
            Panel del asesor
        </a>

        <a href="logout.php" class="btn btn-danger btn-sm">
            Cerrar sesión
        </a>

    </div>
</nav>

<main class="container contenedor">

    <div class="mb-4">
        <h2 class="fw-bold">Crear nueva asesoría</h2>

        <p class="text-muted">
            Registra una asesoría que impartirás como asesor.
        </p>
    </div>

    <?php if ($mensaje !== ""): ?>

        <div class="alert alert-<?php echo escapar($tipoMensaje); ?> alert-dismissible fade show">
            <?php echo escapar($mensaje); ?>

            <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>

    <?php endif; ?>

    <div class="card tarjeta">

        <div class="card-body p-4">

            <div class="alert alert-info">
                <strong>Asesor:</strong>
                <?php echo escapar($asesor["nombre"]); ?>

                <br>

                <small>
                    La asesoría quedará asignada automáticamente a tu cuenta.
                </small>
            </div>

            <form method="POST" action="crear_asesoria_asesor.php">

                <input type="hidden" name="csrf_token"
                       value="<?php echo escapar($_SESSION["csrf_token"]); ?>">

                <div class="mb-3">

                    <label for="id_materia" class="form-label fw-semibold">
                        Materia
                    </label>

                    <select name="id_materia" id="id_materia"
                            class="form-select" required>

                        <option value="">Selecciona una materia</option>

                        <?php while ($materia = $materias->fetch_assoc()): ?>

                            <option value="<?php echo (int)$materia["id_materia"]; ?>"
                                <?php echo (($_POST["id_materia"] ?? "") == $materia["id_materia"]) ? "selected" : ""; ?>>

                                <?php echo escapar($materia["nombre"]); ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

                <div class="mb-3">

                    <label for="id_modalidad" class="form-label fw-semibold">
                        Modalidad
                    </label>

                    <select name="id_modalidad" id="id_modalidad"
                            class="form-select" required>

                        <option value="">Selecciona una modalidad</option>

                        <?php while ($modalidad = $modalidades->fetch_assoc()): ?>

                            <option value="<?php echo (int)$modalidad["id_modalidad"]; ?>"
                                <?php echo (($_POST["id_modalidad"] ?? "") == $modalidad["id_modalidad"]) ? "selected" : ""; ?>>

                                <?php echo escapar($modalidad["nombre"]); ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

                <div class="mb-3">

                    <label for="id_horario" class="form-label fw-semibold">
                        Horario
                    </label>

                    <select name="id_horario" id="id_horario"
                            class="form-select" required>

                        <option value="">Selecciona un horario</option>

                        <?php while ($horario = $horarios->fetch_assoc()): ?>

                            <option value="<?php echo (int)$horario["id_horario"]; ?>"
                                <?php echo (($_POST["id_horario"] ?? "") == $horario["id_horario"]) ? "selected" : ""; ?>>

                                <?php
                                echo date("H:i", strtotime($horario["hora_inicio"]));
                                echo " - ";
                                echo date("H:i", strtotime($horario["hora_fin"]));
                                ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

                <div class="mb-3">

                    <label for="id_aula" class="form-label fw-semibold">
                        Aula
                    </label>

                    <select name="id_aula" id="id_aula" class="form-select"
                        <?php echo $aulaPermiteNull ? "" : "required"; ?>>

                        <option value="">
                            <?php echo $aulaPermiteNull
                                ? "Sin aula asignada (si aplica)"
                                : "Selecciona un aula"; ?>
                        </option>

                        <?php while ($aula = $aulas->fetch_assoc()): ?>

                            <option value="<?php echo (int)$aula["id_aula"]; ?>"
                                <?php echo (($_POST["id_aula"] ?? "") == $aula["id_aula"]) ? "selected" : ""; ?>>

                                <?php
                                echo escapar($aula["nombre"]);
                                echo " - ";
                                echo escapar($aula["edificio"]);
                                echo " (Capacidad: " . (int)$aula["capacidad"] . ")";
                                ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                    <small class="text-muted">
                        Si la modalidad no requiere aula, puedes dejar este campo vacío cuando esté permitido.
                    </small>

                </div>

                <div class="mb-3">

                    <label for="fecha" class="form-label fw-semibold">
                        Fecha de la asesoría
                    </label>

                    <input type="date"
                           name="fecha"
                           id="fecha"
                           class="form-control"
                           min="<?php echo date("Y-m-d"); ?>"
                           value="<?php echo escapar($_POST["fecha"] ?? ""); ?>"
                           required>

                </div>

                <div class="mb-4">

                    <label for="cupo" class="form-label fw-semibold">
                        Cupo máximo de alumnos
                    </label>

                    <input type="number"
                           name="cupo"
                           id="cupo"
                           class="form-control"
                           min="1"
                           value="<?php echo escapar($_POST["cupo"] ?? ""); ?>"
                           placeholder="Ej. 15"
                           required>

                </div>

                <div class="d-flex flex-column flex-md-row gap-2">

                    <button type="submit" class="btn btn-primary">
                        Guardar asesoría
                    </button>

                    <a href="panel_asesor.php" class="btn btn-outline-secondary">
                        Volver al panel
                    </a>

                </div>

            </form>

        </div>

    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
