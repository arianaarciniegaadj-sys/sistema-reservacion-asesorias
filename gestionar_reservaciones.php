
<?php
require_once "conexion.php";
require_once "auth.php";

requerirRol("admin");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Token de seguridad para los formularios
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$mensaje = "";
$tipoMensaje = "info";

// Procesar cambios de estado
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $mensaje = "La solicitud no es válida. Actualiza la página e inténtalo nuevamente.";
        $tipoMensaje = "danger";

    } else {

        $idReservacion = filter_input(INPUT_POST, "id_reservacion", FILTER_VALIDATE_INT);
        $accion = $_POST["accion"] ?? "";

        if (!$idReservacion || !in_array($accion, ["confirmar", "cancelar"], true)) {
            $mensaje = "Los datos enviados no son válidos.";
            $tipoMensaje = "danger";

        } else {

            try {
                $conexion->begin_transaction();

                // Bloquear la reservación y su asesoría durante la operación
                $sql = "SELECT
                            r.id_reservacion,
                            r.estado,
                            r.id_asesoria,
                            a.fecha,
                            a.cupo
                        FROM reservaciones r
                        INNER JOIN asesorias a
                            ON r.id_asesoria = a.id_asesoria
                        WHERE r.id_reservacion = ?
                        FOR UPDATE";

                $stmt = $conexion->prepare($sql);
                $stmt->bind_param("i", $idReservacion);
                $stmt->execute();

                $reservacion = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$reservacion) {
                    throw new Exception("No se encontró la reservación.");

                } elseif ($accion === "confirmar") {

                    if ($reservacion["estado"] === "Confirmada") {
                        throw new Exception("Esta reservación ya está confirmada.");
                    }

                    if ($reservacion["estado"] === "Cancelada") {
                        throw new Exception("No se puede reactivar una reservación cancelada.");

                    }

                    if ($reservacion["fecha"] < date("Y-m-d")) {
                        throw new Exception("No se puede confirmar una reservación de una fecha pasada.");
                    }

                    // Contar las reservaciones confirmadas de esa asesoría
                    $sqlCupo = "SELECT COUNT(*) AS ocupados
                                FROM reservaciones
                                WHERE id_asesoria = ?
                                AND estado = 'Confirmada'
                                AND id_reservacion <> ?";

                    $stmtCupo = $conexion->prepare($sqlCupo);
                    $stmtCupo->bind_param(
                        "ii",
                        $reservacion["id_asesoria"],
                        $idReservacion
                    );
                    $stmtCupo->execute();

                    $ocupados = $stmtCupo->get_result()->fetch_assoc()["ocupados"];
                    $stmtCupo->close();

                    if ($ocupados >= $reservacion["cupo"]) {
                        throw new Exception("No hay lugares disponibles para confirmar esta reservación.");
                    }

                    $nuevoEstado = "Confirmada";

                } else {

                    if ($reservacion["estado"] === "Cancelada") {
                        throw new Exception("Esta reservación ya se encuentra cancelada.");
                    }

                    $nuevoEstado = "Cancelada";
                }

                // Actualizar el estado
                $sqlActualizar = "UPDATE reservaciones
                                  SET estado = ?
                                  WHERE id_reservacion = ?";

                $stmtActualizar = $conexion->prepare($sqlActualizar);
                $stmtActualizar->bind_param(
                    "si",
                    $nuevoEstado,
                    $idReservacion
                );
                $stmtActualizar->execute();
                $stmtActualizar->close();

                $conexion->commit();

                $mensaje = "La reservación se actualizó correctamente. Nuevo estado: " . $nuevoEstado . ".";
                $tipoMensaje = "success";

            } catch (Exception $e) {

                $conexion->rollback();

                $mensaje = $e->getMessage();
                $tipoMensaje = "danger";

            } catch (mysqli_sql_exception $e) {

                $conexion->rollback();

                $mensaje = "Ocurrió un error al actualizar la reservación.";
                $tipoMensaje = "danger";
            }
        }
    }
}

// Filtro por estado
$filtroEstado = $_GET["estado"] ?? "";

$estadosPermitidos = ["Pendiente", "Confirmada", "Cancelada"];

if (!in_array($filtroEstado, $estadosPermitidos, true)) {
    $filtroEstado = "";
}

// Obtener estadísticas
$sqlEstadisticas = "SELECT
    COUNT(*) AS total,
    SUM(estado = 'Pendiente') AS pendientes,
    SUM(estado = 'Confirmada') AS confirmadas,
    SUM(estado = 'Cancelada') AS canceladas
    FROM reservaciones";

$resultadoEstadisticas = $conexion->query($sqlEstadisticas);
$estadisticas = $resultadoEstadisticas->fetch_assoc();

// Consultar reservaciones
$sql = "SELECT
            r.id_reservacion,
            r.fecha_reserva,
            r.estado,
            u.nombre AS alumno,
            u.matricula,
            m.nombre AS materia,
            c.nombre AS carrera,
            ase.nombre AS asesor,
            a.fecha AS fecha_asesoria,
            h.hora_inicio,
            h.hora_fin,
            mo.nombre AS modalidad,
            au.nombre AS aula,
            au.edificio
        FROM reservaciones r
        INNER JOIN usuarios u
            ON r.id_usuario = u.id_usuario
        INNER JOIN asesorias a
            ON r.id_asesoria = a.id_asesoria
        INNER JOIN materias m
            ON a.id_materia = m.id_materia
        INNER JOIN carreras c
            ON m.id_carrera = c.id_carrera
        INNER JOIN asesores ase
            ON a.id_asesor = ase.id_asesor
        INNER JOIN horarios h
            ON a.id_horario = h.id_horario
        INNER JOIN modalidades mo
            ON a.id_modalidad = mo.id_modalidad
        LEFT JOIN aulas au
            ON a.id_aula = au.id_aula";

if ($filtroEstado !== "") {
    $sql .= " WHERE r.estado = ?";
}

$sql .= " ORDER BY a.fecha DESC, h.hora_inicio DESC";

$stmt = $conexion->prepare($sql);

if ($filtroEstado !== "") {
    $stmt->bind_param("s", $filtroEstado);
}

$stmt->execute();
$reservaciones = $stmt->get_result();

function escapar($valor) {
    return htmlspecialchars((string)($valor ?? ""), ENT_QUOTES, "UTF-8");
}

function formatoHora($hora) {
    return date("H:i", strtotime($hora));
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar reservaciones | Administrador</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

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

        .tarjeta-estadistica {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,.06);
        }

        .tabla-contenedor {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,.06);
        }

        .tabla-contenedor table {
            vertical-align: middle;
        }

        .badge {
            font-size: .8rem;
            padding: 7px 10px;
        }

        .acciones {
            min-width: 155px;
        }
    </style>
</head>

<body>

<nav class="navbar navbar-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="panel_admin.php">
            Panel administrativo
        </a>

        <div>
            <a href="panel_admin.php" class="btn btn-outline-light btn-sm">
                Volver al panel
            </a>

            <a href="logout.php" class="btn btn-danger btn-sm">
                Cerrar sesión
            </a>
        </div>
    </div>
</nav>

<div class="container contenedor">

    <div class="mb-4">
        <h2 class="fw-bold">Gestión de reservaciones</h2>
        <p class="text-muted">
            Consulta las reservaciones y administra sus estados.
        </p>
    </div>

    <?php if ($mensaje !== ""): ?>
        <div class="alert alert-<?php echo escapar($tipoMensaje); ?> alert-dismissible fade show">
            <?php echo escapar($mensaje); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Estadísticas -->
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card tarjeta-estadistica">
                <div class="card-body">
                    <p class="text-muted mb-1">Total</p>
                    <h3 class="fw-bold">
                        <?php echo (int)$estadisticas["total"]; ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card tarjeta-estadistica">
                <div class="card-body">
                    <p class="text-muted mb-1">Pendientes</p>
                    <h3 class="fw-bold text-warning">
                        <?php echo (int)$estadisticas["pendientes"]; ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card tarjeta-estadistica">
                <div class="card-body">
                    <p class="text-muted mb-1">Confirmadas</p>
                    <h3 class="fw-bold text-success">
                        <?php echo (int)$estadisticas["confirmadas"]; ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card tarjeta-estadistica">
                <div class="card-body">
                    <p class="text-muted mb-1">Canceladas</p>
                    <h3 class="fw-bold text-danger">
                        <?php echo (int)$estadisticas["canceladas"]; ?>
                    </h3>
                </div>
            </div>
        </div>

    </div>

    <!-- Filtro -->
    <div class="card tarjeta-estadistica mb-4">
        <div class="card-body">

            <form method="GET" class="row align-items-end g-3">

                <div class="col-md-5">
                    <label class="form-label fw-semibold">Filtrar por estado</label>

                    <select name="estado" class="form-select">
                        <option value="">Todas las reservaciones</option>

                        <option value="Pendiente"
                            <?php echo $filtroEstado === "Pendiente" ? "selected" : ""; ?>>
                            Pendientes
                        </option>

                        <option value="Confirmada"
                            <?php echo $filtroEstado === "Confirmada" ? "selected" : ""; ?>>
                            Confirmadas
                        </option>

                        <option value="Cancelada"
                            <?php echo $filtroEstado === "Cancelada" ? "selected" : ""; ?>>
                            Canceladas
                        </option>
                    </select>
                </div>

                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">
                        Aplicar filtro
                    </button>
                </div>

                <div class="col-md-3">
                    <a href="gestionar_reservaciones.php" class="btn btn-outline-secondary w-100">
                        Limpiar filtro
                    </a>
                </div>

            </form>

        </div>
    </div>

    <!-- Tabla de reservaciones -->
    <div class="tabla-contenedor">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Listado de reservaciones</h5>

            <span class="text-muted">
                <?php echo $reservaciones->num_rows; ?> registros
            </span>
        </div>

        <div class="table-responsive">

            <table class="table table-hover">

                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Alumno</th>
                        <th>Materia</th>
                        <th>Asesor</th>
                        <th>Fecha y horario</th>
                        <th>Modalidad</th>
                        <th>Estado</th>
                        <th>Fecha de reserva</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($reservaciones->num_rows > 0): ?>

                    <?php while ($r = $reservaciones->fetch_assoc()): ?>

                        <tr>

                            <td>
                                #<?php echo (int)$r["id_reservacion"]; ?>
                            </td>

                            <td>
                                <strong><?php echo escapar($r["alumno"]); ?></strong>
                                <br>
                                <small class="text-muted">
                                    <?php echo escapar($r["matricula"]); ?>
                                </small>
                                <br>
                                <small class="text-muted">
                                    <?php echo escapar($r["carrera"]); ?>
                                </small>
                            </td>

                            <td>
                                <?php echo escapar($r["materia"]); ?>
                            </td>

                            <td>
                                <?php echo escapar($r["asesor"]); ?>
                            </td>

                            <td>
                                <?php echo date("d/m/Y", strtotime($r["fecha_asesoria"])); ?>
                                <br>
                                <small class="text-muted">
                                    <?php echo formatoHora($r["hora_inicio"]); ?>
                                    -
                                    <?php echo formatoHora($r["hora_fin"]); ?>
                                </small>
                            </td>

                            <td>
                                <?php echo escapar($r["modalidad"]); ?>

                                <?php if (!empty($r["aula"])): ?>
                                    <br>
                                    <small class="text-muted">
                                        <?php echo escapar($r["aula"]); ?>
                                        <?php if (!empty($r["edificio"])): ?>
                                            - <?php echo escapar($r["edificio"]); ?>
                                        <?php endif; ?>
                                    </small>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ($r["estado"] === "Pendiente"): ?>
                                    <span class="badge bg-warning text-dark">Pendiente</span>

                                <?php elseif ($r["estado"] === "Confirmada"): ?>
                                    <span class="badge bg-success">Confirmada</span>

                                <?php else: ?>
                                    <span class="badge bg-danger">Cancelada</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <small>
                                    <?php echo date("d/m/Y H:i", strtotime($r["fecha_reserva"])); ?>
                                </small>
                            </td>

                            <td class="acciones">

                                <?php if ($r["estado"] === "Pendiente"): ?>

                                    <form method="POST" class="mb-2"
                                          onsubmit="return confirm('¿Confirmar esta reservación?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?php echo escapar($_SESSION["csrf_token"]); ?>">

                                        <input type="hidden" name="id_reservacion"
                                               value="<?php echo (int)$r["id_reservacion"]; ?>">

                                        <input type="hidden" name="accion" value="confirmar">

                                        <button type="submit" class="btn btn-success btn-sm w-100">
                                            Confirmar
                                        </button>
                                    </form>

                                    <form method="POST"
                                          onsubmit="return confirm('¿Cancelar esta reservación?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?php echo escapar($_SESSION["csrf_token"]); ?>">

                                        <input type="hidden" name="id_reservacion"
                                               value="<?php echo (int)$r["id_reservacion"]; ?>">

                                        <input type="hidden" name="accion" value="cancelar">

                                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                            Cancelar
                                        </button>
                                    </form>

                                <?php elseif ($r["estado"] === "Confirmada"): ?>

                                    <form method="POST"
                                          onsubmit="return confirm('¿Cancelar esta reservación confirmada?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?php echo escapar($_SESSION["csrf_token"]); ?>">

                                        <input type="hidden" name="id_reservacion"
                                               value="<?php echo (int)$r["id_reservacion"]; ?>">

                                        <input type="hidden" name="accion" value="cancelar">

                                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                            Cancelar
                                        </button>
                                    </form>

                                <?php else: ?>

                                    <span class="text-muted small">
                                        Sin acciones disponibles
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">
                            No se encontraron reservaciones.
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
