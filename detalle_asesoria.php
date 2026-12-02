
<?php
require_once "conexion.php";
require_once "auth.php";

// Obtener el ID de la asesoría
$idAsesoria = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($idAsesoria <= 0) {
    header("Location: index.php");
    exit;
}

// Consultar información de la asesoría
$sql = "
    SELECT
        a.id_asesoria,
        a.fecha,
        a.cupo,
        m.nombre AS materia,
        c.nombre AS carrera,
        ase.nombre AS asesor,
        ase.correo AS correo_asesor,
        ase.telefono AS telefono_asesor,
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
        ) AS lugares_ocupados
    FROM asesorias a
    INNER JOIN materias m ON a.id_materia = m.id_materia
    INNER JOIN carreras c ON m.id_carrera = c.id_carrera
    INNER JOIN asesores ase ON a.id_asesor = ase.id_asesor
    INNER JOIN modalidades mo ON a.id_modalidad = mo.id_modalidad
    INNER JOIN horarios h ON a.id_horario = h.id_horario
    LEFT JOIN aulas au ON a.id_aula = au.id_aula
    WHERE a.id_asesoria = ?
    LIMIT 1
";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $idAsesoria);
$stmt->execute();

$resultado = $stmt->get_result();

if ($resultado->num_rows === 0) {
    $stmt->close();
    header("Location: index.php");
    exit;
}

$asesoria = $resultado->fetch_assoc();
$stmt->close();

// Calcular lugares disponibles
$lugaresDisponibles = (int)$asesoria["cupo"] - (int)$asesoria["lugares_ocupados"];

$fechaPasada = strtotime($asesoria["fecha"]) < strtotime(date("Y-m-d"));

// Comprobar si el alumno ya reservó esta asesoría
$yaReservo = false;

if (usuarioAutenticado() && obtenerRol() === "alumno") {
    $sqlReserva = "
        SELECT id_reservacion
        FROM reservaciones
        WHERE id_usuario = ?
        AND id_asesoria = ?
        AND estado = 'Confirmada'
        LIMIT 1
    ";

    $stmtReserva = $conexion->prepare($sqlReserva);
    $idUsuario = (int)$_SESSION["usuario"]["id_usuario"];

    $stmtReserva->bind_param("ii", $idUsuario, $idAsesoria);
    $stmtReserva->execute();

    $resultadoReserva = $stmtReserva->get_result();
    $yaReservo = $resultadoReserva->num_rows > 0;

    $stmtReserva->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detalle de asesoría | Sistema de Asesorías</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<!-- MENÚ -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">

        <a class="navbar-brand" href="index.php">
            Sistema de Asesorías
        </a>

        <div class="ms-auto d-flex align-items-center gap-2 flex-wrap">

            <a href="index.php" class="btn btn-outline-light btn-sm">
                Inicio
            </a>

            <?php if (usuarioAutenticado()): ?>

                <?php if (obtenerRol() === "alumno"): ?>
                    <a href="mis_reservaciones.php" class="btn btn-light btn-sm">
                        Mis reservaciones
                    </a>
                <?php elseif (obtenerRol() === "admin"): ?>
                    <a href="panel_admin.php" class="btn btn-light btn-sm">
                        Panel administrativo
                    </a>
                <?php endif; ?>

                <a href="logout.php" class="btn btn-outline-light btn-sm">
                    Cerrar sesión
                </a>

            <?php else: ?>

                <a href="login.php" class="btn btn-light btn-sm">
                    Iniciar sesión
                </a>

            <?php endif; ?>

        </div>
    </div>
</nav>

<main class="container py-5">

    <div class="mb-4">
        <a href="index.php" class="text-decoration-none">
            &larr; Volver a las asesorías
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">

            <div class="card border-0 shadow-sm">

                <div class="card-body p-4 p-md-5">

                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">

                        <span class="badge bg-primary">
                            <?= htmlspecialchars($asesoria["modalidad"]) ?>
                        </span>

                        <?php if ($fechaPasada): ?>
                            <span class="badge bg-secondary">Finalizada</span>
                        <?php elseif ($lugaresDisponibles > 0): ?>
                            <span class="badge bg-success">Lugares disponibles</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Cupo lleno</span>
                        <?php endif; ?>

                    </div>

                    <h2 class="fw-bold mb-2">
                        <?= htmlspecialchars($asesoria["materia"]) ?>
                    </h2>

                    <p class="text-muted mb-4">
                        <?= htmlspecialchars($asesoria["carrera"]) ?>
                    </p>

                    <hr>

                    <h5 class="mb-3">Información de la asesoría</h5>

                    <div class="row g-3">

                        <div class="col-md-6">
                            <strong>Asesor:</strong>
                            <p><?= htmlspecialchars($asesoria["asesor"]) ?></p>
                        </div>

                        <div class="col-md-6">
                            <strong>Modalidad:</strong>
                            <p><?= htmlspecialchars($asesoria["modalidad"]) ?></p>
                        </div>

                        <div class="col-md-6">
                            <strong>Fecha:</strong>
                            <p><?= date("d/m/Y", strtotime($asesoria["fecha"])) ?></p>
                        </div>

                        <div class="col-md-6">
                            <strong>Horario:</strong>
                            <p>
                                <?= htmlspecialchars(substr($asesoria["hora_inicio"], 0, 5)) ?>
                                a
                                <?= htmlspecialchars(substr($asesoria["hora_fin"], 0, 5)) ?>
                            </p>
                        </div>

                        <?php if (!empty($asesoria["aula"])): ?>
                            <div class="col-md-6">
                                <strong>Aula:</strong>
                                <p><?= htmlspecialchars($asesoria["aula"]) ?></p>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($asesoria["edificio"])): ?>
                            <div class="col-md-6">
                                <strong>Edificio:</strong>
                                <p><?= htmlspecialchars($asesoria["edificio"]) ?></p>
                            </div>
                        <?php endif; ?>

                        <div class="col-md-6">
                            <strong>Correo del asesor:</strong>
                            <p><?= htmlspecialchars($asesoria["correo_asesor"] ?? "No disponible") ?></p>
                        </div>

                        <div class="col-md-6">
                            <strong>Teléfono del asesor:</strong>
                            <p><?= htmlspecialchars($asesoria["telefono_asesor"] ?? "No disponible") ?></p>
                        </div>

                    </div>

                    <hr>

                    <h5 class="mb-3">Disponibilidad</h5>

                    <div class="row text-center g-3 mb-4">

                        <div class="col-6">
                            <div class="bg-light rounded p-3">
                                <h3 class="text-primary mb-0">
                                    <?= (int)$asesoria["cupo"] ?>
                                </h3>
                                <small class="text-muted">Cupo total</small>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="bg-light rounded p-3">
                                <h3 class="text-success mb-0">
                                    <?= max(0, $lugaresDisponibles) ?>
                                </h3>
                                <small class="text-muted">Lugares disponibles</small>
                            </div>
                        </div>

                    </div>

                    <!-- ACCIONES -->
                    <div class="d-grid gap-2">

                        <?php if ($fechaPasada): ?>

                            <button class="btn btn-secondary" disabled>
                                Esta asesoría ya finalizó
                            </button>

                        <?php elseif ($lugaresDisponibles <= 0): ?>

                            <button class="btn btn-secondary" disabled>
                                No hay lugares disponibles
                            </button>

                        <?php elseif (usuarioAutenticado() && obtenerRol() === "alumno"): ?>

                            <?php if ($yaReservo): ?>

                                <button class="btn btn-success" disabled>
                                    Ya tienes una reservación confirmada
                                </button>

                                <a href="mis_reservaciones.php" class="btn btn-outline-primary">
                                    Ver mis reservaciones
                                </a>

                            <?php else: ?>

                                <form action="reservar.php" method="POST">
                                    <input
                                        type="hidden"
                                        name="id_asesoria"
                                        value="<?= (int)$asesoria["id_asesoria"] ?>"
                                    >

                                    <button type="submit" class="btn btn-primary w-100">
                                        Reservar asesoría
                                    </button>
                                </form>

                            <?php endif; ?>

                        <?php elseif (!usuarioAutenticado()): ?>

                            <a href="login.php" class="btn btn-primary">
                                Inicia sesión para reservar
                            </a>

                        <?php else: ?>

                            <button class="btn btn-secondary" disabled>
                                Los administradores no pueden reservar asesorías
                            </button>

                        <?php endif; ?>

                    </div>

                </div>
            </div>

        </div>
    </div>

</main>

<footer class="bg-dark text-white text-center py-3 mt-5">
    <small>
        Sistema de Reservación de Asesorías | Universidad Tecnológica de Tula-Tepeji
    </small>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
