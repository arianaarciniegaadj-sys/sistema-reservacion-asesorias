
<?php
require_once "conexion.php";
require_once "auth.php";

requerirRol("asesor");

function escapar($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

// Obtener correo de la sesión actual
$correo = $_SESSION["usuario"]["correo"] ?? "";

if ($correo === "") {
    die("No se pudo identificar la cuenta del asesor. Cierra sesión e inicia nuevamente.");
}

$idAsesoria = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

$mensaje = "";
$tipoMensaje = "danger";

// Token CSRF
if (empty($_SESSION["token_asesoria"])) {
    $_SESSION["token_asesoria"] = bin2hex(random_bytes(32));
}

$token = $_SESSION["token_asesoria"];

// Obtener asesor relacionado con la cuenta
$stmt = $conexion->prepare(
    "SELECT id_asesor, nombre
     FROM asesores
     WHERE correo = ?
     LIMIT 1"
);
$stmt->bind_param("s", $correo);
$stmt->execute();
$asesor = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$asesor) {
    die("No se encontró un registro de asesor relacionado con tu cuenta. Verifica que el correo de tu usuario coincida con el de la tabla asesores.");
}

$idAsesor = (int)$asesor["id_asesor"];

// Comprobar si id_aula permite NULL
$consultaAula = $conexion->query(
    "SELECT IS_NULLABLE
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'asesorias'
       AND COLUMN_NAME = 'id_aula'"
);

$columnaAula = $consultaAula->fetch_assoc();
$aulaOpcional = $columnaAula && $columnaAula["IS_NULLABLE"] === "YES";

// Obtener asesoría propia
$stmt = $conexion->prepare(
    "SELECT a.*, m.nombre AS materia
     FROM asesorias a
     INNER JOIN materias m ON a.id_materia = m.id_materia
     WHERE a.id_asesoria = ?
       AND a.id_asesor = ?
       AND a.fecha >= CURDATE()
     LIMIT 1"
);
$stmt->bind_param("ii", $idAsesoria, $idAsesor);
$stmt->execute();
$asesoria = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$asesoria) {
    die("La asesoría no existe, no te pertenece o ya pasó su fecha.");
}

// Comprobar reservaciones activas
$stmt = $conexion->prepare(
    "SELECT COUNT(*) AS total
     FROM reservaciones
     WHERE id_asesoria = ?
       AND estado IN ('Pendiente', 'Confirmada')"
);
$stmt->bind_param("i", $idAsesoria);
$stmt->execute();
$reservacionesActivas = (int)$stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// Obtener catálogos
$materias = $conexion->query(
    "SELECT id_materia, nombre
     FROM materias
     ORDER BY nombre"
)->fetch_all(MYSQLI_ASSOC);

$modalidades = $conexion->query(
    "SELECT id_modalidad, nombre
     FROM modalidades
     ORDER BY nombre"
)->fetch_all(MYSQLI_ASSOC);

$horarios = $conexion->query(
    "SELECT id_horario, hora_inicio, hora_fin
     FROM horarios
     ORDER BY hora_inicio"
)->fetch_all(MYSQLI_ASSOC);

$aulas = $conexion->query(
    "SELECT id_aula, nombre, edificio, capacidad
     FROM aulas
     ORDER BY edificio, nombre"
)->fetch_all(MYSQLI_ASSOC);

// Procesar actualización
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if ($reservacionesActivas > 0) {
        $mensaje = "No puedes modificar esta asesoría porque tiene reservaciones pendientes o confirmadas.";

    } elseif (!hash_equals($token, $_POST["token"] ?? "")) {
        $mensaje = "La solicitud no es válida. Recarga la página e inténtalo nuevamente.";

    } else {

        $idMateria = (int)($_POST["id_materia"] ?? 0);
        $idModalidad = (int)($_POST["id_modalidad"] ?? 0);
        $idHorario = (int)($_POST["id_horario"] ?? 0);

        $idAula = ($_POST["id_aula"] ?? "") === ""
            ? null
            : (int)$_POST["id_aula"];

        $fecha = trim($_POST["fecha"] ?? "");
        $cupo = (int)($_POST["cupo"] ?? 0);

        // Validar fecha
        $fechaValida = false;
        $fechaObjeto = DateTime::createFromFormat("Y-m-d", $fecha);

        if ($fechaObjeto && $fechaObjeto->format("Y-m-d") === $fecha) {
            $fechaValida = $fecha >= date("Y-m-d");
        }

        // Validar materia
        $stmt = $conexion->prepare(
            "SELECT COUNT(*) AS total
             FROM materias
             WHERE id_materia = ?"
        );
        $stmt->bind_param("i", $idMateria);
        $stmt->execute();
        $materiaExiste = (int)$stmt->get_result()->fetch_assoc()["total"] > 0;
        $stmt->close();

        // Validar modalidad
        $stmt = $conexion->prepare(
            "SELECT COUNT(*) AS total
             FROM modalidades
             WHERE id_modalidad = ?"
        );
        $stmt->bind_param("i", $idModalidad);
        $stmt->execute();
        $modalidadExiste = (int)$stmt->get_result()->fetch_assoc()["total"] > 0;
        $stmt->close();

        // Validar horario
        $stmt = $conexion->prepare(
            "SELECT COUNT(*) AS total
             FROM horarios
             WHERE id_horario = ?"
        );
        $stmt->bind_param("i", $idHorario);
        $stmt->execute();
        $horarioExiste = (int)$stmt->get_result()->fetch_assoc()["total"] > 0;
        $stmt->close();

        // Validar aula y capacidad
        $aulaValida = false;

        if ($idAula === null && $aulaOpcional) {
            $aulaValida = true;

        } elseif ($idAula !== null) {

            $stmt = $conexion->prepare(
                "SELECT capacidad
                 FROM aulas
                 WHERE id_aula = ?
                 LIMIT 1"
            );

            $stmt->bind_param("i", $idAula);
            $stmt->execute();
            $resultadoAula = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($resultadoAula) {
                $capacidadAula = (int)$resultadoAula["capacidad"];
                $aulaValida = $cupo <= $capacidadAula;
            }
        }

        if (
            $idMateria <= 0 ||
            $idModalidad <= 0 ||
            $idHorario <= 0 ||
            $cupo <= 0 ||
            !$fechaValida ||
            !$materiaExiste ||
            !$modalidadExiste ||
            !$horarioExiste ||
            !$aulaValida
        ) {
            $mensaje = "Verifica los datos. Asegúrate de seleccionar opciones válidas y respetar la capacidad del aula.";

        } else {

            if ($idAula === null) {

                $stmt = $conexion->prepare(
                    "UPDATE asesorias
                     SET id_materia = ?,
                         id_modalidad = ?,
                         id_horario = ?,
                         id_aula = NULL,
                         fecha = ?,
                         cupo = ?
                     WHERE id_asesoria = ?
                       AND id_asesor = ?"
                );

                $stmt->bind_param(
                    "iiisiii",
                    $idMateria,
                    $idModalidad,
                    $idHorario,
                    $fecha,
                    $cupo,
                    $idAsesoria,
                    $idAsesor
                );

            } else {

                $stmt = $conexion->prepare(
                    "UPDATE asesorias
                     SET id_materia = ?,
                         id_modalidad = ?,
                         id_horario = ?,
                         id_aula = ?,
                         fecha = ?,
                         cupo = ?
                     WHERE id_asesoria = ?
                       AND id_asesor = ?"
                );

                $stmt->bind_param(
                    "iiiisiii",
                    $idMateria,
                    $idModalidad,
                    $idHorario,
                    $idAula,
                    $fecha,
                    $cupo,
                    $idAsesoria,
                    $idAsesor
                );
            }

            if ($stmt->execute()) {

                $mensaje = "La asesoría se actualizó correctamente.";
                $tipoMensaje = "success";

                // Actualizar datos mostrados
                $asesoria["id_materia"] = $idMateria;
                $asesoria["id_modalidad"] = $idModalidad;
                $asesoria["id_horario"] = $idHorario;
                $asesoria["id_aula"] = $idAula;
                $asesoria["fecha"] = $fecha;
                $asesoria["cupo"] = $cupo;

            } else {
                $mensaje = "Ocurrió un error al actualizar la asesoría: " . $stmt->error;
            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar asesoría | Sistema de Asesorías</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand fw-bold" href="panel_asesor.php">
            Sistema de Asesorías
        </a>

        <a href="panel_asesor.php" class="btn btn-outline-light btn-sm">
            Volver al panel
        </a>
    </div>
</nav>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <h3 class="fw-bold mb-1">Editar asesoría</h3>
                    <p class="text-muted mb-4">
                        Modifica los datos de tu asesoría.
                    </p>

                    <?php if ($mensaje !== ""): ?>
                        <div class="alert alert-<?php echo escapar($tipoMensaje); ?>">
                            <?php echo escapar($mensaje); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($reservacionesActivas > 0): ?>

                        <div class="alert alert-warning">
                            Esta asesoría tiene
                            <strong><?php echo $reservacionesActivas; ?></strong>
                            reservación(es) pendiente(s) o confirmada(s).
                            Por seguridad, no es posible modificarla.
                        </div>

                        <a href="panel_asesor.php" class="btn btn-secondary">
                            Volver al panel
                        </a>

                    <?php else: ?>

                        <form method="POST">

                            <input type="hidden" name="token"
                                   value="<?php echo escapar($token); ?>">

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Materia</label>

                                <select name="id_materia" class="form-select" required>
                                    <option value="">Selecciona una materia</option>

                                    <?php foreach ($materias as $materia): ?>
                                        <option
                                            value="<?php echo $materia["id_materia"]; ?>"
                                            <?php echo $asesoria["id_materia"] == $materia["id_materia"] ? "selected" : ""; ?>>
                                            <?php echo escapar($materia["nombre"]); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Modalidad</label>

                                <select name="id_modalidad" class="form-select" required>
                                    <option value="">Selecciona una modalidad</option>

                                    <?php foreach ($modalidades as $modalidad): ?>
                                        <option
                                            value="<?php echo $modalidad["id_modalidad"]; ?>"
                                            <?php echo $asesoria["id_modalidad"] == $modalidad["id_modalidad"] ? "selected" : ""; ?>>
                                            <?php echo escapar($modalidad["nombre"]); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Horario</label>

                                <select name="id_horario" class="form-select" required>
                                    <option value="">Selecciona un horario</option>

                                    <?php foreach ($horarios as $horario): ?>
                                        <option
                                            value="<?php echo $horario["id_horario"]; ?>"
                                            <?php echo $asesoria["id_horario"] == $horario["id_horario"] ? "selected" : ""; ?>>
                                            <?php echo escapar($horario["hora_inicio"]); ?>
                                            -
                                            <?php echo escapar($horario["hora_fin"]); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Aula</label>

                                <select name="id_aula"
                                        class="form-select"
                                        <?php echo !$aulaOpcional ? "required" : ""; ?>>

                                    <?php if ($aulaOpcional): ?>
                                        <option value="">Sin aula asignada</option>
                                    <?php else: ?>
                                        <option value="">Selecciona un aula</option>
                                    <?php endif; ?>

                                    <?php foreach ($aulas as $aula): ?>
                                        <option
                                            value="<?php echo $aula["id_aula"]; ?>"
                                            <?php echo $asesoria["id_aula"] == $aula["id_aula"] ? "selected" : ""; ?>>

                                            <?php
                                            echo escapar(
                                                $aula["nombre"] . " - " .
                                                $aula["edificio"] .
                                                " (Capacidad: " . $aula["capacidad"] . ")"
                                            );
                                            ?>

                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Fecha</label>

                                <input
                                    type="date"
                                    name="fecha"
                                    class="form-control"
                                    min="<?php echo date("Y-m-d"); ?>"
                                    value="<?php echo escapar($asesoria["fecha"]); ?>"
                                    required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold">Cupo disponible</label>

                                <input
                                    type="number"
                                    name="cupo"
                                    class="form-control"
                                    min="1"
                                    value="<?php echo escapar($asesoria["cupo"]); ?>"
                                    required>
                            </div>

                            <div class="d-flex justify-content-between flex-wrap gap-2">
                                <a href="panel_asesor.php" class="btn btn-outline-secondary">
                                    Cancelar
                                </a>

                                <button type="submit" class="btn btn-primary">
                                    Guardar cambios
                                </button>
                            </div>

                        </form>

                    <?php endif; ?>

                </div>
            </div>

        </div>
    </div>
</div>

</body>
</html>
