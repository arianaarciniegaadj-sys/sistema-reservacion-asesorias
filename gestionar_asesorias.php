
<?php
require_once "conexion.php";
require_once "auth.php";

// Solo los administradores pueden gestionar asesorías
requerirRol("admin");

$mensaje = "";
$tipoMensaje = "success";

// Valores iniciales del formulario
$asesoriaEditar = [
    "id_asesoria" => "",
    "id_asesor" => "",
    "id_materia" => "",
    "id_modalidad" => "",
    "id_horario" => "",
    "id_aula" => "",
    "fecha" => "",
    "cupo" => ""
];

// Procesar formulario
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $accion = $_POST["accion"] ?? "";

    // REGISTRAR O ACTUALIZAR ASESORÍA
    if ($accion === "guardar") {

        $idAsesoria = (int)($_POST["id_asesoria"] ?? 0);
        $idAsesor = (int)($_POST["id_asesor"] ?? 0);
        $idMateria = (int)($_POST["id_materia"] ?? 0);
        $idModalidad = (int)($_POST["id_modalidad"] ?? 0);
        $idHorario = (int)($_POST["id_horario"] ?? 0);
        $idAula = (int)($_POST["id_aula"] ?? 0);
        $fecha = trim($_POST["fecha"] ?? "");
        $cupo = (int)($_POST["cupo"] ?? 0);

        // Validar fecha
        $fechaValida = DateTime::createFromFormat("Y-m-d", $fecha);

        if (
            $idAsesor <= 0 ||
            $idMateria <= 0 ||
            $idModalidad <= 0 ||
            $idHorario <= 0 ||
            $cupo <= 0 ||
            !$fechaValida ||
            $fechaValida->format("Y-m-d") !== $fecha
        ) {
            $mensaje = "Verifica que todos los campos obligatorios sean correctos.";
            $tipoMensaje = "danger";

        } elseif ($fecha < date("Y-m-d")) {

            $mensaje = "No puedes registrar una asesoría en una fecha anterior.";
            $tipoMensaje = "danger";

        } else {

            // Comprobar que las referencias seleccionadas existan
            $validar = $conexion->prepare("
                SELECT
                    (SELECT COUNT(*) FROM asesores WHERE id_asesor = ?) AS asesor,
                    (SELECT COUNT(*) FROM materias WHERE id_materia = ?) AS materia,
                    (SELECT COUNT(*) FROM modalidades WHERE id_modalidad = ?) AS modalidad,
                    (SELECT COUNT(*) FROM horarios WHERE id_horario = ?) AS horario
            ");

            $validar->bind_param(
                "iiii",
                $idAsesor,
                $idMateria,
                $idModalidad,
                $idHorario
            );

            $validar->execute();
            $referencias = $validar->get_result()->fetch_assoc();
            $validar->close();

            if (
                !$referencias ||
                !$referencias["asesor"] ||
                !$referencias["materia"] ||
                !$referencias["modalidad"] ||
                !$referencias["horario"]
            ) {
                $mensaje = "Uno de los datos seleccionados ya no existe.";
                $tipoMensaje = "danger";

            } else {

                // Validar aula cuando se selecciona una
                $aulaValida = true;

                if ($idAula > 0) {

                    $validarAula = $conexion->prepare("
                        SELECT COUNT(*)
                        FROM aulas
                        WHERE id_aula = ?
                    ");

                    $validarAula->bind_param("i", $idAula);
                    $validarAula->execute();
                    $validarAula->bind_result($existeAula);
                    $validarAula->fetch();
                    $validarAula->close();

                    $aulaValida = $existeAula > 0;
                }

                if (!$aulaValida) {

                    $mensaje = "El aula seleccionada no existe.";
                    $tipoMensaje = "danger";

                } else {

                    try {

                        if ($idAsesoria > 0) {

                            // ACTUALIZAR ASESORÍA
                            $sql = "
                                UPDATE asesorias
                                SET
                                    id_asesor = ?,
                                    id_materia = ?,
                                    id_modalidad = ?,
                                    id_horario = ?,
                                    id_aula = ?,
                                    fecha = ?,
                                    cupo = ?
                                WHERE id_asesoria = ?
                            ";

                            $stmt = $conexion->prepare($sql);

                            $stmt->bind_param(
                                "iiiiisii",
                                $idAsesor,
                                $idMateria,
                                $idModalidad,
                                $idHorario,
                                $idAula,
                                $fecha,
                                $cupo,
                                $idAsesoria
                            );

                            $stmt->execute();
                            $stmt->close();

                            header("Location: gestionar_asesorias.php?resultado=actualizada");
                            exit;

                        } else {

                            // REGISTRAR NUEVA ASESORÍA
                            $sql = "
                                INSERT INTO asesorias (
                                    id_asesor,
                                    id_materia,
                                    id_modalidad,
                                    id_horario,
                                    id_aula,
                                    fecha,
                                    cupo
                                )
                                VALUES (?, ?, ?, ?, ?, ?, ?)
                            ";

                            $stmt = $conexion->prepare($sql);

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

                            header("Location: gestionar_asesorias.php?resultado=registrada");
                            exit;
                        }

                    } catch (mysqli_sql_exception $e) {

                        error_log("Error al guardar asesoría: " . $e->getMessage());

                        $mensaje = "Ocurrió un error al guardar la asesoría. Verifica los datos e inténtalo nuevamente.";
                        $tipoMensaje = "danger";
                    }
                }
            }
        }

        // Conservar datos del formulario cuando hay errores
        $asesoriaEditar = [
            "id_asesoria" => $idAsesoria,
            "id_asesor" => $idAsesor,
            "id_materia" => $idMateria,
            "id_modalidad" => $idModalidad,
            "id_horario" => $idHorario,
            "id_aula" => $idAula,
            "fecha" => $fecha,
            "cupo" => $cupo
        ];
    }

    // ELIMINAR ASESORÍA
    if ($accion === "eliminar") {

        $idAsesoria = (int)($_POST["id_asesoria"] ?? 0);

        if ($idAsesoria > 0) {

            try {

                // Comprobar si tiene reservaciones
                $stmt = $conexion->prepare("
                    SELECT COUNT(*)
                    FROM reservaciones
                    WHERE id_asesoria = ?
                ");

                $stmt->bind_param("i", $idAsesoria);
                $stmt->execute();
                $stmt->bind_result($totalReservaciones);
                $stmt->fetch();
                $stmt->close();

                if ($totalReservaciones > 0) {

                    header("Location: gestionar_asesorias.php?resultado=tiene_reservaciones");
                    exit;

                } else {

                    $stmt = $conexion->prepare("
                        DELETE FROM asesorias
                        WHERE id_asesoria = ?
                    ");

                    $stmt->bind_param("i", $idAsesoria);
                    $stmt->execute();

                    $eliminadas = $stmt->affected_rows;

                    $stmt->close();

                    if ($eliminadas > 0) {
                        header("Location: gestionar_asesorias.php?resultado=eliminada");
                    } else {
                        header("Location: gestionar_asesorias.php?resultado=no_encontrada");
                    }

                    exit;
                }

            } catch (mysqli_sql_exception $e) {

                error_log("Error al eliminar asesoría: " . $e->getMessage());

                header("Location: gestionar_asesorias.php?resultado=error");
                exit;
            }
        }
    }
}

// Cargar asesoría para editar
if (isset($_GET["editar"])) {

    $idEditar = (int)$_GET["editar"];

    if ($idEditar > 0) {

        $stmt = $conexion->prepare("
            SELECT *
            FROM asesorias
            WHERE id_asesoria = ?
        ");

        $stmt->bind_param("i", $idEditar);
        $stmt->execute();

        $resultadoEditar = $stmt->get_result();

        if ($resultadoEditar->num_rows > 0) {
            $asesoriaEditar = $resultadoEditar->fetch_assoc();
        }

        $stmt->close();
    }
}

// Mensajes de resultado
$mensajes = [
    "registrada" => ["success", "La asesoría se registró correctamente."],
    "actualizada" => ["success", "La asesoría se actualizó correctamente."],
    "eliminada" => ["success", "La asesoría se eliminó correctamente."],
    "tiene_reservaciones" => ["warning", "No puedes eliminar esta asesoría porque tiene reservaciones registradas."],
    "no_encontrada" => ["warning", "No se encontró la asesoría que intentaste eliminar."],
    "error" => ["danger", "Ocurrió un error al procesar la solicitud."]
];

$resultadoMensaje = $_GET["resultado"] ?? "";

if (isset($mensajes[$resultadoMensaje])) {
    $tipoMensaje = $mensajes[$resultadoMensaje][0];
    $mensaje = $mensajes[$resultadoMensaje][1];
}

// Obtener datos para los select
$asesores = $conexion->query("
    SELECT id_asesor, nombre
    FROM asesores
    ORDER BY nombre
");

$materias = $conexion->query("
    SELECT m.id_materia, m.nombre, c.nombre AS carrera
    FROM materias m
    INNER JOIN carreras c ON m.id_carrera = c.id_carrera
    ORDER BY c.nombre, m.nombre
");

$modalidades = $conexion->query("
    SELECT id_modalidad, nombre
    FROM modalidades
    ORDER BY nombre
");

$horarios = $conexion->query("
    SELECT id_horario, hora_inicio, hora_fin
    FROM horarios
    ORDER BY hora_inicio
");

$aulas = $conexion->query("
    SELECT id_aula, nombre, edificio
    FROM aulas
    ORDER BY edificio, nombre
");

// Consultar asesorías registradas
$sqlAsesorias = "
    SELECT
        a.id_asesoria,
        a.fecha,
        a.cupo,
        ase.nombre AS asesor,
        m.nombre AS materia,
        c.nombre AS carrera,
        mo.nombre AS modalidad,
        h.hora_inicio,
        h.hora_fin,
        au.nombre AS aula,
        (
            SELECT COUNT(*)
            FROM reservaciones r
            WHERE r.id_asesoria = a.id_asesoria
            AND r.estado = 'Confirmada'
        ) AS ocupados
    FROM asesorias a
    INNER JOIN asesores ase ON a.id_asesor = ase.id_asesor
    INNER JOIN materias m ON a.id_materia = m.id_materia
    INNER JOIN carreras c ON m.id_carrera = c.id_carrera
    INNER JOIN modalidades mo ON a.id_modalidad = mo.id_modalidad
    INNER JOIN horarios h ON a.id_horario = h.id_horario
    LEFT JOIN aulas au ON a.id_aula = au.id_aula
    ORDER BY a.fecha DESC, h.hora_inicio DESC
";

$resultadoAsesorias = $conexion->query($sqlAsesorias);

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestionar asesorías | Panel administrativo</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<!-- MENÚ -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">

    <div class="container">

        <a class="navbar-brand" href="panel_admin.php">
            Sistema de Asesorías
        </a>

        <div class="ms-auto d-flex gap-2">

            <a href="panel_admin.php" class="btn btn-outline-light btn-sm">
                Panel administrativo
            </a>

            <a href="logout.php" class="btn btn-light btn-sm">
                Cerrar sesión
            </a>

        </div>

    </div>

</nav>


<main class="container py-4">

    <div class="mb-4">

        <h1 class="h2 fw-bold">
            Gestión de asesorías
        </h1>

        <p class="text-muted">
            Registra, consulta, modifica y elimina las asesorías del sistema.
        </p>

    </div>


    <!-- MENSAJES -->
    <?php if ($mensaje !== ""): ?>

        <div class="alert alert-<?= htmlspecialchars($tipoMensaje) ?> alert-dismissible fade show">

            <?= htmlspecialchars($mensaje) ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
            ></button>

        </div>

    <?php endif; ?>


    <!-- FORMULARIO -->
    <div class="card border-0 shadow-sm mb-5">

        <div class="card-body p-4">

            <h4 class="mb-4">

                <?= !empty($asesoriaEditar["id_asesoria"])
                    ? "Editar asesoría"
                    : "Registrar nueva asesoría" ?>

            </h4>

            <form method="POST" action="gestionar_asesorias.php">

                <input type="hidden" name="accion" value="guardar">

                <input
                    type="hidden"
                    name="id_asesoria"
                    value="<?= htmlspecialchars((string)$asesoriaEditar["id_asesoria"]) ?>"
                >

                <div class="row g-3">

                    <!-- ASESOR -->
                    <div class="col-md-6">

                        <label class="form-label">
                            Asesor
                        </label>

                        <select name="id_asesor" class="form-select" required>

                            <option value="">
                                Selecciona un asesor
                            </option>

                            <?php while ($asesor = $asesores->fetch_assoc()): ?>

                                <option
                                    value="<?= $asesor["id_asesor"] ?>"
                                    <?= (string)$asesoriaEditar["id_asesor"] === (string)$asesor["id_asesor"] ? "selected" : "" ?>
                                >
                                    <?= htmlspecialchars($asesor["nombre"]) ?>
                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>


                    <!-- MATERIA -->
                    <div class="col-md-6">

                        <label class="form-label">
                            Materia
                        </label>

                        <select name="id_materia" class="form-select" required>

                            <option value="">
                                Selecciona una materia
                            </option>

                            <?php while ($materia = $materias->fetch_assoc()): ?>

                                <option
                                    value="<?= $materia["id_materia"] ?>"
                                    <?= (string)$asesoriaEditar["id_materia"] === (string)$materia["id_materia"] ? "selected" : "" ?>
                                >
                                    <?= htmlspecialchars($materia["nombre"]) ?>
                                    - <?= htmlspecialchars($materia["carrera"]) ?>
                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>


                    <!-- MODALIDAD -->
                    <div class="col-md-6">

                        <label class="form-label">
                            Modalidad
                        </label>

                        <select name="id_modalidad" class="form-select" required>

                            <option value="">
                                Selecciona una modalidad
                            </option>

                            <?php while ($modalidad = $modalidades->fetch_assoc()): ?>

                                <option
                                    value="<?= $modalidad["id_modalidad"] ?>"
                                    <?= (string)$asesoriaEditar["id_modalidad"] === (string)$modalidad["id_modalidad"] ? "selected" : "" ?>
                                >
                                    <?= htmlspecialchars($modalidad["nombre"]) ?>
                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>


                    <!-- HORARIO -->
                    <div class="col-md-6">

                        <label class="form-label">
                            Horario
                        </label>

                        <select name="id_horario" class="form-select" required>

                            <option value="">
                                Selecciona un horario
                            </option>

                            <?php while ($horario = $horarios->fetch_assoc()): ?>

                                <option
                                    value="<?= $horario["id_horario"] ?>"
                                    <?= (string)$asesoriaEditar["id_horario"] === (string)$horario["id_horario"] ? "selected" : "" ?>
                                >
                                    <?= htmlspecialchars(substr($horario["hora_inicio"], 0, 5)) ?>
                                    -
                                    <?= htmlspecialchars(substr($horario["hora_fin"], 0, 5)) ?>
                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>


                    <!-- AULA -->
                    <div class="col-md-6">

                        <label class="form-label">
                            Aula
                        </label>

                        <select name="id_aula" class="form-select">

                            <option value="0">
                                Sin aula asignada
                            </option>

                            <?php while ($aula = $aulas->fetch_assoc()): ?>

                                <option
                                    value="<?= $aula["id_aula"] ?>"
                                    <?= (string)$asesoriaEditar["id_aula"] === (string)$aula["id_aula"] ? "selected" : "" ?>
                                >
                                    <?= htmlspecialchars($aula["nombre"]) ?>
                                    - <?= htmlspecialchars($aula["edificio"]) ?>
                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>


                    <!-- FECHA -->
                    <div class="col-md-3">

                        <label class="form-label">
                            Fecha
                        </label>

                        <input
                            type="date"
                            name="fecha"
                            class="form-control"
                            min="<?= date("Y-m-d") ?>"
                            value="<?= htmlspecialchars((string)$asesoriaEditar["fecha"]) ?>"
                            required
                        >

                    </div>


                    <!-- CUPO -->
                    <div class="col-md-3">

                        <label class="form-label">
                            Cupo máximo
                        </label>

                        <input
                            type="number"
                            name="cupo"
                            class="form-control"
                            min="1"
                            value="<?= htmlspecialchars((string)$asesoriaEditar["cupo"]) ?>"
                            required
                        >

                    </div>


                    <!-- BOTONES -->
                    <div class="col-12 d-flex gap-2 flex-wrap">

                        <button type="submit" class="btn btn-primary">

                            <?= !empty($asesoriaEditar["id_asesoria"])
                                ? "Guardar cambios"
                                : "Registrar asesoría" ?>

                        </button>

                        <?php if (!empty($asesoriaEditar["id_asesoria"])): ?>

                            <a
                                href="gestionar_asesorias.php"
                                class="btn btn-outline-secondary"
                            >
                                Cancelar edición
                            </a>

                        <?php endif; ?>

                    </div>

                </div>

            </form>

        </div>

    </div>


    <!-- TABLA DE ASESORÍAS -->
    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <h4 class="mb-4">
                Asesorías registradas
            </h4>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">

                        <tr>
                            <th>Materia</th>
                            <th>Asesor</th>
                            <th>Fecha</th>
                            <th>Horario</th>
                            <th>Modalidad</th>
                            <th>Cupo</th>
                            <th>Disponibles</th>
                            <th>Acciones</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if ($resultadoAsesorias->num_rows > 0): ?>

                            <?php while ($asesoria = $resultadoAsesorias->fetch_assoc()): ?>

                                <?php
                                $disponibles = max(
                                    0,
                                    (int)$asesoria["cupo"] - (int)$asesoria["ocupados"]
                                );
                                ?>

                                <tr>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars($asesoria["materia"]) ?>
                                        </strong>

                                        <br>

                                        <small class="text-muted">
                                            <?= htmlspecialchars($asesoria["carrera"]) ?>
                                        </small>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($asesoria["asesor"]) ?>
                                    </td>

                                    <td>
                                        <?= date("d/m/Y", strtotime($asesoria["fecha"])) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(substr($asesoria["hora_inicio"], 0, 5)) ?>
                                        -
                                        <?= htmlspecialchars(substr($asesoria["hora_fin"], 0, 5)) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($asesoria["modalidad"]) ?>
                                    </td>

                                    <td>
                                        <?= (int)$asesoria["cupo"] ?>
                                    </td>

                                    <td>

                                        <?php if ($disponibles > 0): ?>

                                            <span class="badge bg-success">
                                                <?= $disponibles ?>
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-danger">
                                                Sin lugares
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <div class="d-flex gap-2">

                                            <a
                                                href="gestionar_asesorias.php?editar=<?= (int)$asesoria["id_asesoria"] ?>"
                                                class="btn btn-warning btn-sm"
                                            >
                                                Editar
                                            </a>

                                            <form
                                                method="POST"
                                                action="gestionar_asesorias.php"
                                                onsubmit="return confirm('¿Seguro que deseas eliminar esta asesoría?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="accion"
                                                    value="eliminar"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="id_asesoria"
                                                    value="<?= (int)$asesoria["id_asesoria"] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-danger btn-sm"
                                                >
                                                    Eliminar
                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="8" class="text-center text-muted py-4">
                                    No hay asesorías registradas.
                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</main>


<footer class="bg-dark text-white text-center py-3 mt-5">

    <small>
        Sistema de Reservación de Asesorías |
        Universidad Tecnológica de Tula-Tepeji
    </small>

</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
