
<?php
require_once "conexion.php";
require_once "auth.php";

requerirRol("asesor");

$correo = $_SESSION["usuario"]["correo"] ?? "";

function escapar($valor) {
    return htmlspecialchars((string)($valor ?? ""), ENT_QUOTES, "UTF-8");
}

function formatoHora($hora) {
    return date("H:i", strtotime($hora));
}

// Generar token de seguridad para las acciones del asesor
if (empty($_SESSION["token_asesoria"])) {
    $_SESSION["token_asesoria"] = bin2hex(random_bytes(32));
}

$token = $_SESSION["token_asesoria"];

// Mensajes de cancelación
$mensajeCancelacion = "";
$tipoCancelacion = "info";

switch ($_GET["cancelacion"] ?? "") {
    case "correcta":
        $mensajeCancelacion = "La asesoría se canceló correctamente.";
        $tipoCancelacion = "success";
        break;

    case "con_reservaciones":
        $mensajeCancelacion = "No puedes cancelar esta asesoría porque tiene reservaciones registradas.";
        $tipoCancelacion = "warning";
        break;

    case "no_encontrada":
        $mensajeCancelacion = "La asesoría no existe, no te pertenece o ya pasó su fecha.";
        $tipoCancelacion = "danger";
        break;

    case "token":
        $mensajeCancelacion = "La solicitud no es válida. Recarga la página e inténtalo nuevamente.";
        $tipoCancelacion = "danger";
        break;

    case "error":
        $mensajeCancelacion = "No fue posible cancelar la asesoría.";
        $tipoCancelacion = "danger";
        break;
}

// Buscar el registro del asesor mediante su correo
$sqlAsesor = "SELECT id_asesor, nombre, correo, telefono
              FROM asesores
              WHERE correo = ?
              LIMIT 1";

$stmt = $conexion->prepare($sqlAsesor);
$stmt->bind_param("s", $correo);
$stmt->execute();
$asesor = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$asesor) {
    die("No se encontró un registro en la tabla asesores con el correo de tu cuenta. Contacta al administrador.");
}

$idAsesor = (int)$asesor["id_asesor"];

// Total de asesorías futuras
$sqlTotal = "SELECT COUNT(*) AS total
             FROM asesorias
             WHERE id_asesor = ?
             AND fecha >= CURDATE()";

$stmt = $conexion->prepare($sqlTotal);
$stmt->bind_param("i", $idAsesor);
$stmt->execute();
$totalAsesorias = (int)$stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// Total de materias diferentes que imparte
$sqlMaterias = "SELECT COUNT(DISTINCT id_materia) AS total
                FROM asesorias
                WHERE id_asesor = ?
                AND fecha >= CURDATE()";

$stmt = $conexion->prepare($sqlMaterias);
$stmt->bind_param("i", $idAsesor);
$stmt->execute();
$totalMaterias = (int)$stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// Total de reservaciones confirmadas en asesorías futuras
$sqlReservaciones = "SELECT COUNT(*) AS total
                     FROM reservaciones r
                     INNER JOIN asesorias a
                         ON r.id_asesoria = a.id_asesoria
                     WHERE a.id_asesor = ?
                     AND a.fecha >= CURDATE()
                     AND r.estado = 'Confirmada'";

$stmt = $conexion->prepare($sqlReservaciones);
$stmt->bind_param("i", $idAsesor);
$stmt->execute();
$totalReservaciones = (int)$stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// Consultar las asesorías asignadas al asesor
$sqlAsesorias = "SELECT
                    a.id_asesoria,
                    a.fecha,
                    a.cupo,
                    m.nombre AS materia,
                    c.nombre AS carrera,
                    mo.nombre AS modalidad,
                    h.hora_inicio,
                    h.hora_fin,
                    au.nombre AS aula,
                    au.edificio,
                    (
                        SELECT COUNT(*)
                        FROM reservaciones r
                        WHERE r.id_asesoria = a.id_asesoria
                        AND r.estado = 'Confirmada'
                    ) AS ocupados
                 FROM asesorias a
                 INNER JOIN materias m
                    ON a.id_materia = m.id_materia
                 INNER JOIN carreras c
                    ON m.id_carrera = c.id_carrera
                 INNER JOIN modalidades mo
                    ON a.id_modalidad = mo.id_modalidad
                 INNER JOIN horarios h
                    ON a.id_horario = h.id_horario
                 LEFT JOIN aulas au
                    ON a.id_aula = au.id_aula
                 WHERE a.id_asesor = ?
                 AND a.fecha >= CURDATE()
                 ORDER BY a.fecha ASC, h.hora_inicio ASC";

$stmt = $conexion->prepare($sqlAsesorias);
$stmt->bind_param("i", $idAsesor);
$stmt->execute();
$asesorias = $stmt->get_result();

// Consultar alumnos inscritos en las asesorías futuras
$sqlAlumnos = "SELECT
                    r.id_asesoria,
                    u.nombre,
                    u.matricula
               FROM reservaciones r
               INNER JOIN usuarios u
                    ON r.id_usuario = u.id_usuario
               INNER JOIN asesorias a
                    ON r.id_asesoria = a.id_asesoria
               WHERE a.id_asesor = ?
               AND a.fecha >= CURDATE()
               AND r.estado = 'Confirmada'
               ORDER BY a.fecha ASC, u.nombre ASC";

$stmtAlumnos = $conexion->prepare($sqlAlumnos);
$stmtAlumnos->bind_param("i", $idAsesor);
$stmtAlumnos->execute();
$resultadoAlumnos = $stmtAlumnos->get_result();

$alumnosPorAsesoria = [];

while ($alumno = $resultadoAlumnos->fetch_assoc()) {
    $id = (int)$alumno["id_asesoria"];

    if (!isset($alumnosPorAsesoria[$id])) {
        $alumnosPorAsesoria[$id] = [];
    }

    $alumnosPorAsesoria[$id][] = $alumno;
}

$stmtAlumnos->close();

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Panel del asesor</title>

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
            padding-top: 35px;
            padding-bottom: 50px;
        }

        .tarjeta {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,.06);
        }

        .numero {
            font-size: 30px;
            font-weight: bold;
        }

        .tabla-contenedor {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,.06);
        }
    </style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-dark">
    <div class="container">

        <a class="navbar-brand fw-bold" href="panel_asesor.php">
            Panel del asesor
        </a>

        <div>
            <span class="text-white me-3">
                <?php echo escapar($asesor["nombre"]); ?>
            </span>

            <a href="logout.php" class="btn btn-danger btn-sm">
                Cerrar sesión
            </a>
        </div>

    </div>
</nav>

<div class="container contenedor">

    <!-- MENSAJES DE CANCELACIÓN -->
    <?php if ($mensajeCancelacion !== ""): ?>

        <div class="alert alert-<?php echo escapar($tipoCancelacion); ?> alert-dismissible fade show"
             role="alert">

            <?php echo escapar($mensajeCancelacion); ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Cerrar">
            </button>

        </div>

    <?php endif; ?>

    <!-- BIENVENIDA -->
    <div class="mb-4">

        <h2 class="fw-bold">
            ¡Bienvenido, <?php echo escapar($asesor["nombre"]); ?>!
        </h2>

        <p class="text-muted">
            Desde aquí puedes administrar tus asesorías y revisar los alumnos inscritos.
        </p>

    </div>

    <!-- INFORMACIÓN DEL ASESOR -->
    <div class="card tarjeta mb-4">

        <div class="card-body">

            <h5 class="fw-bold mb-3">Información del asesor</h5>

            <div class="row">

                <div class="col-md-6 mb-2">
                    <strong>Nombre:</strong>
                    <?php echo escapar($asesor["nombre"]); ?>
                </div>

                <div class="col-md-6 mb-2">
                    <strong>Correo:</strong>
                    <?php echo escapar($asesor["correo"]); ?>
                </div>

                <div class="col-md-6 mb-2">
                    <strong>Teléfono:</strong>
                    <?php echo escapar($asesor["telefono"]); ?>
                </div>

                <div class="col-md-6 mb-2">
                    <strong>ID de asesor:</strong>
                    <?php echo $idAsesor; ?>
                </div>

            </div>

        </div>
    </div>

    <!-- ESTADÍSTICAS -->
    <div class="row g-3 mb-4">

        <div class="col-md-4">

            <div class="card tarjeta">
                <div class="card-body">

                    <p class="text-muted mb-1">Próximas asesorías</p>

                    <div class="numero text-primary">
                        <?php echo $totalAsesorias; ?>
                    </div>

                </div>
            </div>

        </div>

        <div class="col-md-4">

            <div class="card tarjeta">
                <div class="card-body">

                    <p class="text-muted mb-1">Materias asignadas</p>

                    <div class="numero text-success">
                        <?php echo $totalMaterias; ?>
                    </div>

                </div>
            </div>

        </div>

        <div class="col-md-4">

            <div class="card tarjeta">
                <div class="card-body">

                    <p class="text-muted mb-1">Alumnos inscritos</p>

                    <div class="numero text-warning">
                        <?php echo $totalReservaciones; ?>
                    </div>

                </div>
            </div>

        </div>

    </div>

    <!-- MIS ASESORÍAS -->
    <div class="tabla-contenedor">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

            <div>
                <h5 class="fw-bold mb-1">Mis asesorías</h5>

                <p class="text-muted mb-0">
                    Consulta, crea y administra tus asesorías.
                </p>
            </div>

            <a href="crear_asesoria_asesor.php" class="btn btn-primary">
                + Crear asesoría
            </a>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead class="table-dark">

                    <tr>
                        <th>Materia</th>
                        <th>Carrera</th>
                        <th>Fecha</th>
                        <th>Horario</th>
                        <th>Modalidad</th>
                        <th>Lugares</th>
                        <th>Acciones</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($asesorias->num_rows > 0): ?>

                        <?php while ($a = $asesorias->fetch_assoc()): ?>

                            <?php
                                $id = (int)$a["id_asesoria"];
                                $ocupados = (int)$a["ocupados"];
                                $cupo = (int)$a["cupo"];
                                $disponibles = max(0, $cupo - $ocupados);
                            ?>

                            <tr>

                                <!-- MATERIA -->
                                <td>
                                    <strong>
                                        <?php echo escapar($a["materia"]); ?>
                                    </strong>
                                </td>

                                <!-- CARRERA -->
                                <td>
                                    <?php echo escapar($a["carrera"]); ?>
                                </td>

                                <!-- FECHA -->
                                <td>
                                    <?php echo date("d/m/Y", strtotime($a["fecha"])); ?>
                                </td>

                                <!-- HORARIO -->
                                <td>
                                    <?php echo formatoHora($a["hora_inicio"]); ?>
                                    -
                                    <?php echo formatoHora($a["hora_fin"]); ?>
                                </td>

                                <!-- MODALIDAD Y AULA -->
                                <td>

                                    <?php echo escapar($a["modalidad"]); ?>

                                    <?php if (!empty($a["aula"])): ?>

                                        <br>

                                        <small class="text-muted">

                                            <?php echo escapar($a["aula"]); ?>

                                            <?php if (!empty($a["edificio"])): ?>
                                                - <?php echo escapar($a["edificio"]); ?>
                                            <?php endif; ?>

                                        </small>

                                    <?php endif; ?>

                                </td>

                                <!-- LUGARES -->
                                <td>

                                    <span class="badge bg-primary">
                                        <?php echo $ocupados; ?> / <?php echo $cupo; ?>
                                    </span>

                                    <br>

                                    <small class="text-muted">
                                        <?php echo $disponibles; ?> disponibles
                                    </small>

                                </td>

                                <!-- ACCIONES -->
                                <td>

                                    <div class="d-flex flex-wrap gap-2">

                                        <!-- VER ALUMNOS -->
                                        <button
                                            class="btn btn-outline-primary btn-sm"
                                            type="button"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#alumnos<?php echo $id; ?>">

                                            Ver alumnos

                                        </button>

                                        <!-- EDITAR -->
                                        <a
                                            href="editar_asesoria_asesor.php?id=<?php echo $id; ?>"
                                            class="btn btn-outline-warning btn-sm">

                                            Editar

                                        </a>

                                        <!-- CANCELAR -->
                                        <form
                                            action="cancelar_asesoria_asesor.php"
                                            method="POST"
                                            class="d-inline"
                                            onsubmit="return confirm('¿Estás seguro de que deseas cancelar esta asesoría? Esta acción no se puede deshacer.');">

                                            <input
                                                type="hidden"
                                                name="id_asesoria"
                                                value="<?php echo $id; ?>">

                                            <input
                                                type="hidden"
                                                name="token"
                                                value="<?php echo escapar($token); ?>">

                                            <button
                                                type="submit"
                                                class="btn btn-outline-danger btn-sm">

                                                Cancelar

                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                            <!-- DESPLEGABLE DE ALUMNOS -->
                            <tr>

                                <td colspan="7" class="p-0 border-0">

                                    <div class="collapse" id="alumnos<?php echo $id; ?>">

                                        <div class="p-3 bg-light">

                                            <h6 class="fw-bold">
                                                Alumnos inscritos en esta asesoría
                                            </h6>

                                            <?php if (!empty($alumnosPorAsesoria[$id])): ?>

                                                <div class="table-responsive">

                                                    <table class="table table-sm table-bordered bg-white mb-0">

                                                        <thead>
                                                            <tr>
                                                                <th>Nombre del alumno</th>
                                                                <th>Matrícula</th>
                                                            </tr>
                                                        </thead>

                                                        <tbody>

                                                            <?php foreach ($alumnosPorAsesoria[$id] as $alumno): ?>

                                                                <tr>

                                                                    <td>
                                                                        <?php echo escapar($alumno["nombre"]); ?>
                                                                    </td>

                                                                    <td>
                                                                        <?php echo escapar($alumno["matricula"]); ?>
                                                                    </td>

                                                                </tr>

                                                            <?php endforeach; ?>

                                                        </tbody>

                                                    </table>

                                                </div>

                                            <?php else: ?>

                                                <p class="text-muted mb-0">
                                                    Todavía no hay alumnos inscritos.
                                                </p>

                                            <?php endif; ?>

                                        </div>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="7" class="text-center text-muted py-4">

                                No tienes asesorías programadas actualmente.

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

<?php
$stmt->close();
$conexion->close();
?>
