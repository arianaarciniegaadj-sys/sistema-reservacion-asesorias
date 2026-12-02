
<?php
require_once "conexion.php";
require_once "auth.php";

// Obtener filtros
$filtroCarrera = isset($_GET["carrera"]) ? (int)$_GET["carrera"] : 0;
$filtroMateria = isset($_GET["materia"]) ? (int)$_GET["materia"] : 0;
$filtroModalidad = isset($_GET["modalidad"]) ? (int)$_GET["modalidad"] : 0;
$filtroFecha = trim($_GET["fecha"] ?? "");

// Validar formato de fecha
if ($filtroFecha !== "") {
    $fechaValida = DateTime::createFromFormat("Y-m-d", $filtroFecha);

    if (!$fechaValida || $fechaValida->format("Y-m-d") !== $filtroFecha) {
        $filtroFecha = "";
    }
}

// Obtener carreras
$resultadoCarreras = $conexion->query(
    "SELECT id_carrera, nombre FROM carreras ORDER BY nombre"
);

// Obtener materias
$resultadoMaterias = $conexion->query(
    "SELECT id_materia, nombre FROM materias ORDER BY nombre"
);

// Obtener modalidades
$resultadoModalidades = $conexion->query(
    "SELECT id_modalidad, nombre FROM modalidades ORDER BY nombre"
);

// Construir consulta de asesorías
$sql = "
    SELECT
        a.id_asesoria,
        a.fecha,
        a.cupo,
        m.nombre AS materia,
        c.nombre AS carrera,
        ase.nombre AS asesor,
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
    WHERE a.fecha >= CURDATE()
";

if ($filtroCarrera > 0) {
    $sql .= " AND c.id_carrera = " . $filtroCarrera;
}

if ($filtroMateria > 0) {
    $sql .= " AND m.id_materia = " . $filtroMateria;
}

if ($filtroModalidad > 0) {
    $sql .= " AND mo.id_modalidad = " . $filtroModalidad;
}

if ($filtroFecha !== "") {
    $fechaSQL = $conexion->real_escape_string($filtroFecha);
    $sql .= " AND DATE(a.fecha) = '$fechaSQL'";
}

$sql .= " ORDER BY a.fecha ASC, h.hora_inicio ASC";

$resultadoAsesorias = $conexion->query($sql);

if (!$resultadoAsesorias) {
    die("Error al consultar las asesorías: " . $conexion->error);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio | Sistema de Reservación de Asesorías</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<!-- MENÚ DE NAVEGACIÓN -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">

        <a class="navbar-brand" href="index.php">
            Sistema de Asesorías
        </a>

        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#menuPrincipal"
            aria-controls="menuPrincipal"
            aria-expanded="false"
            aria-label="Mostrar menú"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menuPrincipal">

            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link active" href="index.php">Inicio</a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2 flex-wrap">

                <?php if (usuarioAutenticado()): ?>

                    <span class="text-white">
                        Hola, <?= htmlspecialchars($_SESSION["usuario"]["nombre"]) ?>
                    </span>

                    <?php if (obtenerRol() === "admin"): ?>
                        <a href="panel_admin.php" class="btn btn-light btn-sm">
                            Panel administrativo
                        </a>
                    <?php elseif (obtenerRol() === "alumno"): ?>
                        <a href="mis_reservaciones.php" class="btn btn-light btn-sm">
                            Mis reservaciones
                        </a>
                    <?php endif; ?>

                    <a href="logout.php" class="btn btn-outline-light btn-sm">
                        Cerrar sesión
                    </a>

                <?php else: ?>

                    <a href="login.php" class="btn btn-outline-light btn-sm">
                        Iniciar sesión
                    </a>

                    <a href="registro.php" class="btn btn-light btn-sm">
                        Registrarse
                    </a>

                <?php endif; ?>

            </div>
        </div>
    </div>
</nav>

<!-- ENCABEZADO -->
<header class="bg-white border-bottom">
    <div class="container py-5">
        <h1 class="display-6 fw-bold">Asesorías disponibles</h1>

        <p class="text-muted mb-0">
            Consulta las asesorías disponibles y reserva un espacio
            para recibir apoyo académico.
        </p>
    </div>
</header>

<main class="container py-4">

    <!-- FILTROS -->
    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <h5 class="card-title mb-3">Buscar asesorías</h5>

            <form method="GET" action="index.php">
                <div class="row g-3">

                    <div class="col-md-3">
                        <label for="carrera" class="form-label">Carrera</label>

                        <select name="carrera" id="carrera" class="form-select">
                            <option value="0">Todas las carreras</option>

                            <?php while ($carrera = $resultadoCarreras->fetch_assoc()): ?>
                                <option
                                    value="<?= $carrera["id_carrera"] ?>"
                                    <?= $filtroCarrera === (int)$carrera["id_carrera"] ? "selected" : "" ?>
                                >
                                    <?= htmlspecialchars($carrera["nombre"]) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="materia" class="form-label">Materia</label>

                        <select name="materia" id="materia" class="form-select">
                            <option value="0">Todas las materias</option>

                            <?php while ($materia = $resultadoMaterias->fetch_assoc()): ?>
                                <option
                                    value="<?= $materia["id_materia"] ?>"
                                    <?= $filtroMateria === (int)$materia["id_materia"] ? "selected" : "" ?>
                                >
                                    <?= htmlspecialchars($materia["nombre"]) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="modalidad" class="form-label">Modalidad</label>

                        <select name="modalidad" id="modalidad" class="form-select">
                            <option value="0">Todas las modalidades</option>

                            <?php while ($modalidad = $resultadoModalidades->fetch_assoc()): ?>
                                <option
                                    value="<?= $modalidad["id_modalidad"] ?>"
                                    <?= $filtroModalidad === (int)$modalidad["id_modalidad"] ? "selected" : "" ?>
                                >
                                    <?= htmlspecialchars($modalidad["nombre"]) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="fecha" class="form-label">Fecha</label>

                        <input
                            type="date"
                            name="fecha"
                            id="fecha"
                            class="form-control"
                            min="<?= date("Y-m-d") ?>"
                            value="<?= htmlspecialchars($filtroFecha) ?>"
                        >
                    </div>

                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            Buscar
                        </button>

                        <a href="index.php" class="btn btn-outline-secondary">
                            Limpiar filtros
                        </a>
                    </div>

                </div>
            </form>

        </div>
    </section>

    <!-- LISTADO DE ASESORÍAS -->
    <section>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0">Próximas asesorías</h4>
        </div>

        <div class="row g-4">

            <?php if ($resultadoAsesorias->num_rows > 0): ?>

                <?php while ($asesoria = $resultadoAsesorias->fetch_assoc()): ?>

                    <?php
                    $lugaresDisponibles = (int)$asesoria["cupo"] - (int)$asesoria["lugares_ocupados"];
                    ?>

                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 border-0 shadow-sm">

                            <div class="card-body">

                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge bg-primary">
                                        <?= htmlspecialchars($asesoria["modalidad"]) ?>
                                    </span>

                                    <?php if ($lugaresDisponibles > 0): ?>
                                        <span class="badge bg-success">
                                            Disponible
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">
                                            Sin lugares
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <h5 class="card-title">
                                    <?= htmlspecialchars($asesoria["materia"]) ?>
                                </h5>

                                <p class="text-muted mb-2">
                                    <?= htmlspecialchars($asesoria["carrera"]) ?>
                                </p>

                                <hr>

                                <p class="mb-2">
                                    <strong>Asesor:</strong>
                                    <?= htmlspecialchars($asesoria["asesor"]) ?>
                                </p>

                                <p class="mb-2">
                                    <strong>Fecha:</strong>
                                    <?= date("d/m/Y", strtotime($asesoria["fecha"])) ?>
                                </p>

                                <p class="mb-2">
                                    <strong>Horario:</strong>
                                    <?= htmlspecialchars(substr($asesoria["hora_inicio"], 0, 5)) ?>
                                    a
                                    <?= htmlspecialchars(substr($asesoria["hora_fin"], 0, 5)) ?>
                                </p>

                                <?php if (!empty($asesoria["aula"])): ?>
                                    <p class="mb-2">
                                        <strong>Aula:</strong>
                                        <?= htmlspecialchars($asesoria["aula"]) ?>

                                        <?php if (!empty($asesoria["edificio"])): ?>
                                            - <?= htmlspecialchars($asesoria["edificio"]) ?>
                                        <?php endif; ?>
                                    </p>
                                <?php endif; ?>

                                <p class="mb-0">
                                    <strong>Lugares disponibles:</strong>
                                    <?= max(0, $lugaresDisponibles) ?>
                                    de
                                    <?= (int)$asesoria["cupo"] ?>
                                </p>

                            </div>

                            <div class="card-footer bg-white border-0 p-3">

                                <a
                                    href="detalle_asesoria.php?id=<?= (int)$asesoria["id_asesoria"] ?>"
                                    class="btn btn-primary w-100"
                                >
                                    Ver detalles
                                </a>

                            </div>

                        </div>
                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="col-12">
                    <div class="alert alert-info text-center">
                        No se encontraron asesorías disponibles con los filtros seleccionados.
                    </div>
                </div>

            <?php endif; ?>

        </div>
    </section>

</main>

<footer class="bg-dark text-white text-center py-3 mt-5">
    <div class="container">
        <small>
            Sistema de Reservación de Asesorías | Universidad Tecnológica de Tula-Tepeji
        </small>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
