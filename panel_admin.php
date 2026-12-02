
<?php
require_once "conexion.php";
require_once "auth.php";

requerirRol("admin");

// ======================================
// ESTADÍSTICAS DEL SISTEMA
// ======================================

$estadisticas = [
    "usuarios" => 0,
    "alumnos" => 0,
    "asesores" => 0,
    "asesorias" => 0,
    "reservaciones" => 0
];

$sqlEstadisticas = "
    SELECT
        (SELECT COUNT(*) FROM usuarios) AS usuarios,
        (SELECT COUNT(*) FROM usuarios WHERE rol = 'alumno') AS alumnos,
        (SELECT COUNT(*) FROM asesores) AS asesores,
        (SELECT COUNT(*) FROM asesorias WHERE fecha >= CURDATE()) AS asesorias,
        (SELECT COUNT(*) FROM reservaciones WHERE estado = 'Confirmada') AS reservaciones
";

$resultadoEstadisticas = $conexion->query($sqlEstadisticas);

if ($resultadoEstadisticas) {
    $estadisticas = $resultadoEstadisticas->fetch_assoc();
}

// ======================================
// ÚLTIMAS RESERVACIONES
// ======================================

$sqlReservaciones = "
    SELECT
        r.id_reservacion,
        r.fecha_reserva,
        r.estado,
        u.nombre AS alumno,
        u.matricula,
        m.nombre AS materia,
        ase.nombre AS asesor,
        a.fecha AS fecha_asesoria,
        h.hora_inicio,
        h.hora_fin
    FROM reservaciones r
    INNER JOIN usuarios u
        ON r.id_usuario = u.id_usuario
    INNER JOIN asesorias a
        ON r.id_asesoria = a.id_asesoria
    INNER JOIN materias m
        ON a.id_materia = m.id_materia
    INNER JOIN asesores ase
        ON a.id_asesor = ase.id_asesor
    INNER JOIN horarios h
        ON a.id_horario = h.id_horario
    ORDER BY r.fecha_reserva DESC
    LIMIT 8
";

$reservaciones = $conexion->query($sqlReservaciones);

function formatoEstado($estado) {
    switch ($estado) {
        case "Confirmada":
            return '<span class="badge bg-success">Confirmada</span>';

        case "Pendiente":
            return '<span class="badge bg-warning text-dark">Pendiente</span>';

        case "Cancelada":
            return '<span class="badge bg-danger">Cancelada</span>';

        default:
            return '<span class="badge bg-secondary">Desconocido</span>';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de administración</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<!-- ======================================
     BARRA DE NAVEGACIÓN
====================================== -->

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="panel_admin.php">
            Sistema de Asesorías
        </a>

        <div class="d-flex align-items-center gap-3">
            <span class="text-white">
                Administrador:
                <?= htmlspecialchars($_SESSION["usuario"]["nombre"] ?? "Administrador") ?>
            </span>

            <a href="logout.php" class="btn btn-outline-light btn-sm">
                Cerrar sesión
            </a>
        </div>
    </div>
</nav>

<!-- ======================================
     CONTENIDO PRINCIPAL
====================================== -->

<main class="container py-4">

    <div class="mb-4">
        <h2 class="fw-bold">Panel de administración</h2>
        <p class="text-muted mb-0">
            Bienvenido. Desde aquí puedes administrar el sistema de reservación de asesorías.
        </p>
    </div>

    <!-- ESTADÍSTICAS -->

    <div class="row g-3 mb-4">

        <div class="col-md-6 col-lg">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Usuarios registrados</p>
                    <h3 class="fw-bold mb-0">
                        <?= (int)$estadisticas["usuarios"] ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Alumnos</p>
                    <h3 class="fw-bold mb-0">
                        <?= (int)$estadisticas["alumnos"] ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Asesores</p>
                    <h3 class="fw-bold mb-0">
                        <?= (int)$estadisticas["asesores"] ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Asesorías próximas</p>
                    <h3 class="fw-bold mb-0">
                        <?= (int)$estadisticas["asesorias"] ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Reservaciones confirmadas</p>
                    <h3 class="fw-bold mb-0">
                        <?= (int)$estadisticas["reservaciones"] ?>
                    </h3>
                </div>
            </div>
        </div>

    </div>

    <!-- MÓDULOS DE ADMINISTRACIÓN -->

    <h4 class="fw-bold mb-3">Administración del sistema</h4>

    <div class="row g-3 mb-5">

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Gestión de asesorías</h5>
                    <p class="text-muted">
                        Registra, consulta, modifica y elimina asesorías.
                    </p>
                    <a href="gestionar_asesorias.php" class="btn btn-primary">
                        Administrar asesorías
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Gestión de asesores</h5>
                    <p class="text-muted">
                        Consulta, registra, modifica y administra los asesores.
                    </p>
                    <a href="gestionar_asesores.php" class="btn btn-primary">
                        Administrar asesores
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Gestión de materias</h5>
                    <p class="text-muted">
                        Administra las materias y sus carreras correspondientes.
                    </p>
                    <a href="gestionar_materias.php" class="btn btn-primary">
                        Administrar materias
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Gestión de horarios</h5>
                    <p class="text-muted">
                        Registra y administra los horarios disponibles para las asesorías.
                    </p>
                    <a href="gestionar_horarios.php" class="btn btn-primary">
                        Administrar horarios
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Gestión de aulas</h5>
                    <p class="text-muted">
                        Registra y administra las aulas disponibles en la universidad.
                    </p>
                    <a href="gestionar_aulas.php" class="btn btn-primary">
                        Administrar aulas
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Gestión de modalidades</h5>
                    <p class="text-muted">
                        Administra las modalidades presenciales y virtuales.
                    </p>
                    <a href="gestionar_modalidades.php" class="btn btn-primary">
                        Administrar modalidades
                    </a>
                </div>
            </div>
        </div>   
        
        
        <div class="col-md-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">Gestionar reservaciones</h5>

                    <p class="card-text text-muted">
                        Consultar reservaciones, revisar sus estados y confirmar o cancelar solicitudes.
                    </p>

                    <a href="gestionar_reservaciones.php" class="btn btn-primary">
                        Administrar reservaciones
                    </a>
                </div>
            </div>
        </div>


    </div>

    <!-- ÚLTIMAS RESERVACIONES -->

    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Últimas reservaciones</h5>
        </div>

        <div class="card-body">

            <?php if ($reservaciones && $reservaciones->num_rows > 0): ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>Alumno</th>
                                <th>Matrícula</th>
                                <th>Materia</th>
                                <th>Asesor</th>
                                <th>Fecha de asesoría</th>
                                <th>Horario</th>
                                <th>Estado</th>
                                <th>Fecha de reservación</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php while ($fila = $reservaciones->fetch_assoc()): ?>

                                <tr>
                                    <td>
                                        <?= htmlspecialchars($fila["alumno"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($fila["matricula"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($fila["materia"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($fila["asesor"]) ?>
                                    </td>

                                    <td>
                                        <?= date("d/m/Y", strtotime($fila["fecha_asesoria"])) ?>
                                    </td>

                                    <td>
                                        <?= date("H:i", strtotime($fila["hora_inicio"])) ?>
                                        -
                                        <?= date("H:i", strtotime($fila["hora_fin"])) ?>
                                    </td>

                                    <td>
                                        <?= formatoEstado($fila["estado"]) ?>
                                    </td>

                                    <td>
                                        <?= date("d/m/Y H:i", strtotime($fila["fecha_reserva"])) ?>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="alert alert-info mb-0">
                    Todavía no hay reservaciones registradas.
                </div>

            <?php endif; ?>

        </div>
    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
