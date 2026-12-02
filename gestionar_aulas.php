

<?php
require_once "conexion.php";
require_once "auth.php";

requerirRol("admin");

$mensaje = "";
$tipoMensaje = "info";
$aulaEditar = null;

// ======================================
// PROCESAR FORMULARIOS
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $accion = $_POST["accion"] ?? "";

    // ==================================
    // REGISTRAR O ACTUALIZAR AULA
    // ==================================

    if ($accion === "registrar" || $accion === "actualizar") {

        $id = (int)($_POST["id_aula"] ?? 0);
        $nombre = trim($_POST["nombre"] ?? "");
        $edificio = trim($_POST["edificio"] ?? "");
        $capacidad = (int)($_POST["capacidad"] ?? 0);

        if ($nombre === "" || $edificio === "" || $capacidad <= 0) {

            $mensaje = "Completa todos los campos con información válida.";
            $tipoMensaje = "danger";

        } else {

            // Comprobar que no exista otra aula con el mismo nombre y edificio
            $sqlDuplicado = "
                SELECT id_aula
                FROM aulas
                WHERE nombre = ?
                AND edificio = ?
                AND id_aula != ?
            ";

            $stmt = $conexion->prepare($sqlDuplicado);
            $stmt->bind_param("ssi", $nombre, $edificio, $id);
            $stmt->execute();

            $duplicado = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if ($duplicado) {

                $mensaje = "Ya existe un aula con ese nombre en el edificio seleccionado.";
                $tipoMensaje = "warning";

            } else {

                if ($accion === "registrar") {

                    $sql = "
                        INSERT INTO aulas (nombre, edificio, capacidad)
                        VALUES (?, ?, ?)
                    ";

                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("ssi", $nombre, $edificio, $capacidad);

                    if ($stmt->execute()) {
                        header("Location: gestionar_aulas.php?resultado=registrada");
                        exit;
                    } else {
                        $mensaje = "No fue posible registrar el aula.";
                        $tipoMensaje = "danger";
                    }

                    $stmt->close();

                } else {

                    if ($id <= 0) {

                        $mensaje = "El aula seleccionada no es válida.";
                        $tipoMensaje = "danger";

                    } else {

                        // Evitar reducir la capacidad por debajo del cupo
                        // de alguna asesoría que utiliza esta aula.
                        $sqlCapacidad = "
                            SELECT COUNT(*) AS total
                            FROM asesorias a
                            WHERE a.id_aula = ?
                            AND a.cupo > ?
                        ";

                        $stmt = $conexion->prepare($sqlCapacidad);
                        $stmt->bind_param("ii", $id, $capacidad);
                        $stmt->execute();

                        $conflicto = (int)$stmt->get_result()->fetch_assoc()["total"] > 0;
                        $stmt->close();

                        if ($conflicto) {

                            $mensaje = "No puedes establecer una capacidad menor al cupo de una asesoría asignada a esta aula.";
                            $tipoMensaje = "warning";

                        } else {

                            $sql = "
                                UPDATE aulas
                                SET nombre = ?, edificio = ?, capacidad = ?
                                WHERE id_aula = ?
                            ";

                            $stmt = $conexion->prepare($sql);
                            $stmt->bind_param("ssii", $nombre, $edificio, $capacidad, $id);

                            if ($stmt->execute()) {
                                header("Location: gestionar_aulas.php?resultado=actualizada");
                                exit;
                            } else {
                                $mensaje = "No fue posible actualizar el aula.";
                                $tipoMensaje = "danger";
                            }

                            $stmt->close();
                        }
                    }
                }
            }
        }
    }

    // ==================================
    // ELIMINAR AULA
    // ==================================

    if ($accion === "eliminar") {

        $id = (int)($_POST["id_aula"] ?? 0);

        if ($id > 0) {

            $sqlComprobar = "
                SELECT COUNT(*) AS total
                FROM asesorias
                WHERE id_aula = ?
            ";

            $stmt = $conexion->prepare($sqlComprobar);
            $stmt->bind_param("i", $id);
            $stmt->execute();

            $resultado = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ((int)$resultado["total"] > 0) {

                header("Location: gestionar_aulas.php?resultado=tiene_asesorias");
                exit;

            } else {

                $sqlEliminar = "
                    DELETE FROM aulas
                    WHERE id_aula = ?
                ";

                $stmt = $conexion->prepare($sqlEliminar);
                $stmt->bind_param("i", $id);

                if ($stmt->execute()) {
                    header("Location: gestionar_aulas.php?resultado=eliminada");
                    exit;
                } else {
                    header("Location: gestionar_aulas.php?resultado=error");
                    exit;
                }

                $stmt->close();
            }

        } else {

            $mensaje = "El aula seleccionada no es válida.";
            $tipoMensaje = "danger";
        }
    }
}

// ======================================
// MENSAJES
// ======================================

if (isset($_GET["resultado"])) {

    switch ($_GET["resultado"]) {

        case "registrada":
            $mensaje = "El aula se registró correctamente.";
            $tipoMensaje = "success";
            break;

        case "actualizada":
            $mensaje = "El aula se actualizó correctamente.";
            $tipoMensaje = "success";
            break;

        case "eliminada":
            $mensaje = "El aula se eliminó correctamente.";
            $tipoMensaje = "success";
            break;

        case "tiene_asesorias":
            $mensaje = "No se puede eliminar porque el aula tiene asesorías asignadas.";
            $tipoMensaje = "warning";
            break;

        case "error":
            $mensaje = "Ocurrió un error al eliminar el aula.";
            $tipoMensaje = "danger";
            break;
    }
}

// ======================================
// CARGAR AULA PARA EDITAR
// ======================================

if (isset($_GET["editar"])) {

    $idEditar = (int)$_GET["editar"];

    if ($idEditar > 0) {

        $stmt = $conexion->prepare(
            "SELECT * FROM aulas WHERE id_aula = ?"
        );

        $stmt->bind_param("i", $idEditar);
        $stmt->execute();

        $aulaEditar = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

// ======================================
// CONSULTAR AULAS
// ======================================

$sqlAulas = "
    SELECT
        au.id_aula,
        au.nombre,
        au.edificio,
        au.capacidad,
        COUNT(a.id_asesoria) AS total_asesorias
    FROM aulas au
    LEFT JOIN asesorias a
        ON au.id_aula = a.id_aula
    GROUP BY
        au.id_aula,
        au.nombre,
        au.edificio,
        au.capacidad
    ORDER BY au.edificio, au.nombre
";

$aulas = $conexion->query($sqlAulas);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestión de aulas</title>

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

        <h2 class="fw-bold">Gestión de aulas</h2>

        <p class="text-muted">
            Registra y administra los espacios físicos disponibles para las asesorías.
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
                        <?= $aulaEditar ? "Editar aula" : "Registrar aula" ?>
                    </h5>

                </div>

                <div class="card-body">

                    <form method="POST" action="gestionar_aulas.php">

                        <input
                            type="hidden"
                            name="accion"
                            value="<?= $aulaEditar ? "actualizar" : "registrar" ?>"
                        >

                        <?php if ($aulaEditar): ?>

                            <input
                                type="hidden"
                                name="id_aula"
                                value="<?= (int)$aulaEditar["id_aula"] ?>"
                            >

                        <?php endif; ?>

                        <div class="mb-3">

                            <label class="form-label">Nombre del aula</label>

                            <input
                                type="text"
                                name="nombre"
                                class="form-control"
                                maxlength="100"
                                placeholder="Ej. Aula 203"
                                value="<?= htmlspecialchars($aulaEditar["nombre"] ?? "") ?>"
                                required
                            >

                        </div>

                        <div class="mb-3">

                            <label class="form-label">Edificio</label>

                            <input
                                type="text"
                                name="edificio"
                                class="form-control"
                                maxlength="100"
                                placeholder="Ej. Edificio A"
                                value="<?= htmlspecialchars($aulaEditar["edificio"] ?? "") ?>"
                                required
                            >

                        </div>

                        <div class="mb-3">

                            <label class="form-label">Capacidad de personas</label>

                            <input
                                type="number"
                                name="capacidad"
                                class="form-control"
                                min="1"
                                max="1000"
                                placeholder="Ej. 30"
                                value="<?= htmlspecialchars((string)($aulaEditar["capacidad"] ?? "")) ?>"
                                required
                            >

                        </div>

                        <button type="submit" class="btn btn-primary w-100">

                            <?= $aulaEditar ? "Guardar cambios" : "Registrar aula" ?>

                        </button>

                        <?php if ($aulaEditar): ?>

                            <a href="gestionar_aulas.php" class="btn btn-secondary w-100 mt-2">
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

                    <h5 class="fw-bold mb-0">Aulas registradas</h5>

                </div>

                <div class="card-body">

                    <?php if ($aulas && $aulas->num_rows > 0): ?>

                        <div class="table-responsive">

                            <table class="table table-hover align-middle">

                                <thead class="table-light">

                                    <tr>
                                        <th>ID</th>
                                        <th>Aula</th>
                                        <th>Edificio</th>
                                        <th>Capacidad</th>
                                        <th>Asesorías</th>
                                        <th>Acciones</th>
                                    </tr>

                                </thead>

                                <tbody>

                                    <?php while ($fila = $aulas->fetch_assoc()): ?>

                                        <tr>

                                            <td>
                                                <?= (int)$fila["id_aula"] ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($fila["nombre"]) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($fila["edificio"]) ?>
                                            </td>

                                            <td>
                                                <?= (int)$fila["capacidad"] ?> personas
                                            </td>

                                            <td>
                                                <span class="badge bg-info text-dark">
                                                    <?= (int)$fila["total_asesorias"] ?>
                                                </span>
                                            </td>

                                            <td>

                                                <div class="d-flex gap-1">

                                                    <a
                                                        href="gestionar_aulas.php?editar=<?= (int)$fila["id_aula"] ?>"
                                                        class="btn btn-warning btn-sm"
                                                    >
                                                        Editar
                                                    </a>

                                                    <form
                                                        method="POST"
                                                        action="gestionar_aulas.php"
                                                        onsubmit="return confirm('¿Estás seguro de eliminar esta aula?');"
                                                    >

                                                        <input type="hidden" name="accion" value="eliminar">

                                                        <input
                                                            type="hidden"
                                                            name="id_aula"
                                                            value="<?= (int)$fila["id_aula"] ?>"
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
                            Todavía no hay aulas registradas.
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