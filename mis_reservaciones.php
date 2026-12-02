
<?php
require_once "conexion.php";
require_once "auth.php";

// Solo los alumnos pueden consultar sus reservaciones
requerirRol("alumno");

$idUsuario = (int)$_SESSION["usuario"]["id_usuario"];

// Consultar reservaciones del alumno
$sql = "
    SELECT
        r.id_reservacion,
        r.fecha_reserva,
        r.estado,

        a.id_asesoria,
        a.fecha AS fecha_asesoria,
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
            FROM reservaciones r2
            WHERE r2.id_asesoria = a.id_asesoria
            AND r2.estado = 'Confirmada'
        ) AS lugares_ocupados

    FROM reservaciones r

    INNER JOIN asesorias a
        ON r.id_asesoria = a.id_asesoria

    INNER JOIN materias m
        ON a.id_materia = m.id_materia

    INNER JOIN carreras c
        ON m.id_carrera = c.id_carrera

    INNER JOIN asesores ase
        ON a.id_asesor = ase.id_asesor

    INNER JOIN modalidades mo
        ON a.id_modalidad = mo.id_modalidad

    INNER JOIN horarios h
        ON a.id_horario = h.id_horario

    LEFT JOIN aulas au
        ON a.id_aula = au.id_aula

    WHERE r.id_usuario = ?

    ORDER BY a.fecha DESC, h.hora_inicio DESC
";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $idUsuario);
$stmt->execute();

$resultado = $stmt->get_result();

$reservaciones = [];

while ($fila = $resultado->fetch_assoc()) {
    $reservaciones[] = $fila;
}

$stmt->close();

// Contar reservaciones por estado
$totalReservaciones = count($reservaciones);
$confirmadas = 0;
$pendientes = 0;
$canceladas = 0;

foreach ($reservaciones as $reservacion) {

    if ($reservacion["estado"] === "Confirmada") {
        $confirmadas++;

    } elseif ($reservacion["estado"] === "Pendiente") {
        $pendientes++;

    } elseif ($reservacion["estado"] === "Cancelada") {
        $canceladas++;
    }
}

// Mensajes de resultado
$mensajes = [
    "reservada" => [
        "tipo" => "success",
        "texto" => "Tu asesoría se reservó correctamente."
    ],

    "cancelada" => [
        "tipo" => "success",
        "texto" => "Tu reservación fue cancelada correctamente."
    ],

    "no_cancelada" => [
        "tipo" => "warning",
        "texto" => "No fue posible cancelar la reservación. Puede que ya esté cancelada o que la asesoría haya pasado."
    ],

    "duplicada" => [
        "tipo" => "warning",
        "texto" => "Ya tienes una reservación confirmada para esta asesoría."
    ],

    "reservacion_invalida" => [
        "tipo" => "danger",
        "texto" => "La reservación seleccionada no es válida."
    ],

    "error" => [
        "tipo" => "danger",
        "texto" => "Ocurrió un error al procesar tu solicitud."
    ]
];

$mensajeResultado = $_GET["resultado"] ?? "";

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mis reservaciones | Sistema de Asesorías</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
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
                    <a class="nav-link" href="index.php">
                        Inicio
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link active" href="mis_reservaciones.php">
                        Mis reservaciones
                    </a>
                </li>

            </ul>

            <div class="d-flex align-items-center gap-2 flex-wrap">

                <span class="text-white">
                    Hola, <?= htmlspecialchars($_SESSION["usuario"]["nombre"]) ?>
                </span>

                <a href="logout.php" class="btn btn-outline-light btn-sm">
                    Cerrar sesión
                </a>

            </div>

        </div>

    </div>

</nav>

<!-- ENCABEZADO -->
<header class="bg-white border-bottom">

    <div class="container py-4">

        <h1 class="h2 fw-bold mb-2">
            Mis reservaciones
        </h1>

        <p class="text-muted mb-0">
            Consulta el estado de tus reservaciones y administra tus asesorías.
        </p>

    </div>

</header>

<main class="container py-4">

    <!-- MENSAJES -->
    <?php if (isset($mensajes[$mensajeResultado])): ?>

        <div class="alert alert-<?= $mensajes[$mensajeResultado]["tipo"] ?> alert-dismissible fade show">

            <?= htmlspecialchars($mensajes[$mensajeResultado]["texto"]) ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Cerrar"
            ></button>

        </div>

    <?php endif; ?>


    <!-- RESUMEN DE RESERVACIONES -->
    <div class="row g-3 mb-4">

        <div class="col-md-3">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body">

                    <p class="text-muted mb-1">
                        Total de reservaciones
                    </p>

                    <h3 class="fw-bold mb-0">
                        <?= $totalReservaciones ?>
                    </h3>

                </div>

            </div>

        </div>

        <div class="col-md-3">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body">

                    <p class="text-muted mb-1">
                        Confirmadas
                    </p>

                    <h3 class="fw-bold text-success mb-0">
                        <?= $confirmadas ?>
                    </h3>

                </div>

            </div>

        </div>

        <div class="col-md-3">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body">

                    <p class="text-muted mb-1">
                        Pendientes
                    </p>

                    <h3 class="fw-bold text-warning mb-0">
                        <?= $pendientes ?>
                    </h3>

                </div>

            </div>

        </div>

        <div class="col-md-3">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body">

                    <p class="text-muted mb-1">
                        Canceladas
                    </p>

                    <h3 class="fw-bold text-danger mb-0">
                        <?= $canceladas ?>
                    </h3>

                </div>

            </div>

        </div>

    </div>


    <!-- LISTADO DE RESERVACIONES -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

        <h4 class="mb-0">
            Historial de reservaciones
        </h4>

        <a href="index.php" class="btn btn-primary btn-sm">
            Buscar asesorías
        </a>

    </div>


    <?php if ($totalReservaciones > 0): ?>

        <div class="row g-4">

            <?php foreach ($reservaciones as $reservacion): ?>

                <?php

                $fechaAsesoria = strtotime($reservacion["fecha_asesoria"]);
                $fechaActual = strtotime(date("Y-m-d"));

                $esFutura = $fechaAsesoria >= $fechaActual;

                $puedeCancelar =
                    $reservacion["estado"] === "Confirmada"
                    && $esFutura;

                $lugaresDisponibles =
                    (int)$reservacion["cupo"]
                    - (int)$reservacion["lugares_ocupados"];

                ?>

                <div class="col-12">

                    <div class="card border-0 shadow-sm">

                        <div class="card-body p-4">

                            <!-- ENCABEZADO -->
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">

                                <div>

                                    <h5 class="fw-bold mb-1">
                                        <?= htmlspecialchars($reservacion["materia"]) ?>
                                    </h5>

                                    <p class="text-muted mb-0">
                                        <?= htmlspecialchars($reservacion["carrera"]) ?>
                                    </p>

                                </div>


                                <!-- ESTADO DE LA RESERVACIÓN -->
                                <?php if ($reservacion["estado"] === "Confirmada"): ?>

                                    <span class="badge bg-success">
                                        Confirmada
                                    </span>

                                <?php elseif ($reservacion["estado"] === "Pendiente"): ?>

                                    <span class="badge bg-warning text-dark">
                                        Pendiente
                                    </span>

                                <?php elseif ($reservacion["estado"] === "Cancelada"): ?>

                                    <span class="badge bg-danger">
                                        Cancelada
                                    </span>

                                <?php endif; ?>

                            </div>

                            <hr>


                            <!-- INFORMACIÓN DE LA ASESORÍA -->
                            <div class="row g-3">

                                <div class="col-md-4">

                                    <strong>Asesor:</strong>

                                    <p class="mb-0">
                                        <?= htmlspecialchars($reservacion["asesor"]) ?>
                                    </p>

                                </div>

                                <div class="col-md-4">

                                    <strong>Fecha:</strong>

                                    <p class="mb-0">
                                        <?= date("d/m/Y", $fechaAsesoria) ?>
                                    </p>

                                </div>

                                <div class="col-md-4">

                                    <strong>Horario:</strong>

                                    <p class="mb-0">

                                        <?= htmlspecialchars(substr($reservacion["hora_inicio"], 0, 5)) ?>

                                        a

                                        <?= htmlspecialchars(substr($reservacion["hora_fin"], 0, 5)) ?>

                                    </p>

                                </div>

                                <div class="col-md-4">

                                    <strong>Modalidad:</strong>

                                    <p class="mb-0">
                                        <?= htmlspecialchars($reservacion["modalidad"]) ?>
                                    </p>

                                </div>

                                <div class="col-md-4">

                                    <strong>Aula:</strong>

                                    <p class="mb-0">

                                        <?php if (!empty($reservacion["aula"])): ?>

                                            <?= htmlspecialchars($reservacion["aula"]) ?>

                                            <?php if (!empty($reservacion["edificio"])): ?>

                                                - <?= htmlspecialchars($reservacion["edificio"]) ?>

                                            <?php endif; ?>

                                        <?php else: ?>

                                            No asignada

                                        <?php endif; ?>

                                    </p>

                                </div>

                                <div class="col-md-4">

                                    <strong>Lugares disponibles:</strong>

                                    <p class="mb-0">

                                        <?= max(0, $lugaresDisponibles) ?>

                                        de

                                        <?= (int)$reservacion["cupo"] ?>

                                    </p>

                                </div>

                                <div class="col-md-4">

                                    <strong>Fecha de reservación:</strong>

                                    <p class="mb-0">

                                        <?= date(
                                            "d/m/Y H:i",
                                            strtotime($reservacion["fecha_reserva"])
                                        ) ?>

                                    </p>

                                </div>

                                <div class="col-md-4">

                                    <strong>Folio:</strong>

                                    <p class="mb-0">
                                        #<?= (int)$reservacion["id_reservacion"] ?>
                                    </p>

                                </div>

                            </div>

                            <hr>


                            <!-- BOTONES DE ACCIÓN -->
                            <div class="d-flex gap-2 flex-wrap">

                                <a
                                    href="detalle_asesoria.php?id=<?= (int)$reservacion["id_asesoria"] ?>"
                                    class="btn btn-outline-primary btn-sm"
                                >
                                    Ver asesoría
                                </a>


                                <?php if ($puedeCancelar): ?>

                                    <form
                                        action="cancelar_reservacion.php"
                                        method="POST"
                                        onsubmit="return confirm('¿Estás seguro de que deseas cancelar esta reservación?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="id_reservacion"
                                            value="<?= (int)$reservacion["id_reservacion"] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-danger btn-sm"
                                        >
                                            Cancelar reservación
                                        </button>

                                    </form>

                                <?php elseif (
                                    $reservacion["estado"] === "Confirmada"
                                    && !$esFutura
                                ): ?>

                                    <span class="badge bg-secondary p-2">
                                        Asesoría finalizada
                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <!-- SIN RESERVACIONES -->
        <div class="card border-0 shadow-sm">

            <div class="card-body text-center py-5">

                <h5 class="mb-2">
                    Aún no tienes reservaciones
                </h5>

                <p class="text-muted">
                    Cuando reserves una asesoría, aparecerá aquí.
                </p>

                <a href="index.php" class="btn btn-primary">
                    Consultar asesorías
                </a>

            </div>

        </div>

    <?php endif; ?>

</main>


<!-- PIE DE PÁGINA -->
<footer class="bg-dark text-white text-center py-3 mt-5">

    <div class="container">

        <small>
            Sistema de Reservación de Asesorías |
            Universidad Tecnológica de Tula-Tepeji
        </small>

    </div>

</footer>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
