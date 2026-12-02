
<?php
require_once "conexion.php";
require_once "auth.php";

requerirRol("admin");

$mensaje = "";
$tipoMensaje = "info";
$horarioEditar = null;

// ======================================
// PROCESAR FORMULARIOS
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $accion = $_POST["accion"] ?? "";

    if ($accion === "registrar" || $accion === "actualizar") {

        $id = (int)($_POST["id_horario"] ?? 0);
        $horaInicio = $_POST["hora_inicio"] ?? "";
        $horaFin = $_POST["hora_fin"] ?? "";

        if ($horaInicio === "" || $horaFin === "") {

            $mensaje = "Debes completar ambas horas.";
            $tipoMensaje = "danger";

        } elseif ($horaInicio >= $horaFin) {

            $mensaje = "La hora de inicio debe ser anterior a la hora de fin.";
            $tipoMensaje = "danger";

        } else {

            // Evitar horarios duplicados
            $sqlDuplicado = "
                SELECT id_horario
                FROM horarios
                WHERE hora_inicio = ?
                AND hora_fin = ?
                AND id_horario != ?
            ";

            $stmt = $conexion->prepare($sqlDuplicado);
            $stmt->bind_param("ssi", $horaInicio, $horaFin, $id);
            $stmt->execute();

            $duplicado = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if ($duplicado) {

                $mensaje = "Este horario ya se encuentra registrado.";
                $tipoMensaje = "warning";

            } else {

                if ($accion === "registrar") {

                    $sql = "
                        INSERT INTO horarios (hora_inicio, hora_fin)
                        VALUES (?, ?)
                    ";

                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("ss", $horaInicio, $horaFin);

                    if ($stmt->execute()) {
                        header("Location: gestionar_horarios.php?resultado=registrado");
                        exit;
                    } else {
                        $mensaje = "No fue posible registrar el horario.";
                        $tipoMensaje = "danger";
                    }

                    $stmt->close();

                } else {

                    if ($id <= 0) {

                        $mensaje = "El horario seleccionado no es válido.";
                        $tipoMensaje = "danger";

                    } else {

                        $sql = "
                            UPDATE horarios
                            SET hora_inicio = ?, hora_fin = ?
                            WHERE id_horario = ?
                        ";

                        $stmt = $conexion->prepare($sql);
                        $stmt->bind_param("ssi", $horaInicio, $horaFin, $id);

                        if ($stmt->execute()) {
                            header("Location: gestionar_horarios.php?resultado=actualizado");
                            exit;
                        } else {
                            $mensaje = "No fue posible actualizar el horario.";
                            $tipoMensaje = "danger";
                        }

                        $stmt->close();
                    }
                }
            }
        }
    }

    // ==================================
    // ELIMINAR HORARIO
    // ==================================

    if ($accion === "eliminar") {

        $id = (int)($_POST["id_horario"] ?? 0);

        if ($id > 0) {

            $sqlComprobar = "
                SELECT COUNT(*) AS total
                FROM asesorias
                WHERE id_horario = ?
            ";

            $stmt = $conexion->prepare($sqlComprobar);
            $stmt->bind_param("i", $id);
            $stmt->execute();

            $resultado = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ((int)$resultado["total"] > 0) {

                header("Location: gestionar_horarios.php?resultado=tiene_asesorias");
                exit;

            } else {

                $sqlEliminar = "
                    DELETE FROM horarios
                    WHERE id_horario = ?
                ";

                $stmt = $conexion->prepare($sqlEliminar);
                $stmt->bind_param("i", $id);

                if ($stmt->execute()) {
                    header("Location: gestionar_horarios.php?resultado=eliminado");
                    exit;
                } else {
                    header("Location: gestionar_horarios.php?resultado=error");
                    exit;
                }

                $stmt->close();
            }

        } else {

            $mensaje = "El horario seleccionado no es válido.";
            $tipoMensaje = "danger";
        }
    }
}

// ======================================
// MENSAJES
// ======================================

if (isset($_GET["resultado"])) {

    switch ($_GET["resultado"]) {

        case "registrado":
            $mensaje = "El horario se registró correctamente.";
            $tipoMensaje = "success";
            break;

        case "actualizado":
            $mensaje = "El horario se actualizó correctamente.";
            $tipoMensaje = "success";
            break;

        case "eliminado":
            $mensaje = "El horario se eliminó correctamente.";
            $tipoMensaje = "success";
            break;

        case "tiene_asesorias":
            $mensaje = "No se puede eliminar porque tiene asesorías relacionadas.";
            $tipoMensaje = "warning";
            break;

        case "error":
            $mensaje = "Ocurrió un error al eliminar el horario.";
            $tipoMensaje = "danger";
            break;
    }
}

// ======================================
// CARGAR HORARIO PARA EDITAR
// ======================================

if (isset($_GET["editar"])) {

    $idEditar = (int)$_GET["editar"];

    if ($idEditar > 0) {

        $stmt = $conexion->prepare(
            "SELECT * FROM horarios WHERE id_horario = ?"
        );

        $stmt->bind_param("i", $idEditar);
        $stmt->execute();

        $horarioEditar = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

// ======================================
// CONSULTAR HORARIOS
// ======================================

$sqlHorarios = "
    SELECT
        h.id_horario,
        h.hora_inicio,
        h.hora_fin,
        COUNT(a.id_asesoria) AS total_asesorias
    FROM horarios h
    LEFT JOIN asesorias a
        ON h.id_horario = a.id_horario
    GROUP BY
        h.id_horario,
        h.hora_inicio,
        h.hora_fin
    ORDER BY h.hora_inicio ASC
";

$horarios = $conexion->query($sqlHorarios);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestión de horarios</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">

    <div class="container">

        <a class="navbar-brand fw-bold" href="panel_admin.php">
            Sistema de Asesorías
        </a>

        <div class="d-flex gap-2">

            <a href="panel_admin.php" class="btn btn-outline-light btn-sm">
                Panel principal
            </a>

            <a href="logout.php" class="btn btn-outline-light btn-sm">
                Cerrar sesión
            </a>

        </div>

    </div>

</nav>

<main class="container py-4">

    <div class="mb-4">

        <h2 class="fw-bold">Gestión de horarios</h2>

        <p class="text-muted">
            Administra los horarios disponibles para las asesorías.
        </p>

    </div>

    <?php if ($mensaje !== ""): ?>

        <div class="alert alert-<?= $tipoMensaje ?> alert-dismissible fade show">

            <?= htmlspecialchars($mensaje) ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>

    <div class="row g-4">

        <!-- FORMULARIO -->

        <div class="col-lg-4">

            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white py-3">

                    <h5 class="fw-bold mb-0">
                        <?= $horarioEditar ? "Editar horario" : "Registrar horario" ?>
                    </h5>

                </div>

                <div class="card-body">

                    <form method="POST" action="gestionar_horarios.php">

                        <input
                            type="hidden"
                            name="accion"
                            value="<?= $horarioEditar ? "actualizar" : "registrar" ?>"
                        >

                        <?php if ($horarioEditar): ?>

                            <input
                                type="hidden"
                                name="id_horario"
                                value="<?= (int)$horarioEditar["id_horario"] ?>"
                            >

                        <?php endif; ?>

                        <div class="mb-3">

                            <label class="form-label">Hora de inicio</label>

                            <input
                                type="time"
                                name="hora_inicio"
                                class="form-control"
                                value="<?= htmlspecialchars(substr($horarioEditar["hora_inicio"] ?? "", 0, 5)) ?>"
                                required
                            >

                        </div>

                        <div class="mb-3">

                            <label class="form-label">Hora de fin</label>

                            <input
                                type="time"
                                name="hora_fin"
                                class="form-control"
                                value="<?= htmlspecialchars(substr($horarioEditar["hora_fin"] ?? "", 0, 5)) ?>"
                                required
                            >

                        </div>

                        <button type="submit" class="btn btn-primary w-100">

                            <?= $horarioEditar ? "Guardar cambios" : "Registrar horario" ?>

                        </button>

                        <?php if ($horarioEditar): ?>

                            <a href="gestionar_horarios.php" class="btn btn-secondary w-100 mt-2">
                                Cancelar edición
                            </a>

                        <?php endif; ?>

                    </form>

                </div>

            </div>

        </div>

        <!-- TABLA -->

        <div class="col-lg-8">

            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white py-3">

                    <h5 class="fw-bold mb-0">Horarios registrados</h5>

                </div>

                <div class="card-body">

                    <?php if ($horarios && $horarios->num_rows > 0): ?>

                        <div class="table-responsive">

                            <table class="table table-hover align-middle">

                                <thead class="table-light">

                                    <tr>
                                        <th>ID</th>
                                        <th>Hora de inicio</th>
                                        <th>Hora de fin</th>
                                        <th>Asesorías</th>
                                        <th>Acciones</th>
                                    </tr>

                                </thead>

                                <tbody>

                                    <?php while ($fila = $horarios->fetch_assoc()): ?>

                                        <tr>

                                            <td>
                                                <?= (int)$fila["id_horario"] ?>
                                            </td>

                                            <td>
                                                <?= date("H:i", strtotime($fila["hora_inicio"])) ?>
                                            </td>

                                            <td>
                                                <?= date("H:i", strtotime($fila["hora_fin"])) ?>
                                            </td>

                                            <td>
                                                <span class="badge bg-info text-dark">
                                                    <?= (int)$fila["total_asesorias"] ?>
                                                </span>
                                            </td>

                                            <td>

                                                <div class="d-flex gap-1">

                                                    <a
                                                        href="gestionar_horarios.php?editar=<?= (int)$fila["id_horario"] ?>"
                                                        class="btn btn-warning btn-sm"
                                                    >
                                                        Editar
                                                    </a>

                                                    <form
                                                        method="POST"
                                                        action="gestionar_horarios.php"
                                                        onsubmit="return confirm('¿Estás seguro de eliminar este horario?');"
                                                    >

                                                        <input type="hidden" name="accion" value="eliminar">

                                                        <input
                                                            type="hidden"
                                                            name="id_horario"
                                                            value="<?= (int)$fila["id_horario"] ?>"
                                                        >

                                                        <button type="submit" class="btn btn-danger btn-sm">
                                                            Eliminar
                                                        </button>

                                                    </form>

                                                </div>

                                            </td>

                                        </tr>

                                    <?php endwhile; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php else: ?>

                        <div class="alert alert-info mb-0">
                            Todavía no hay horarios registrados.
                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
