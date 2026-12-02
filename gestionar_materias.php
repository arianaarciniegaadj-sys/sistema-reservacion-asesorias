
<?php
require_once "conexion.php";
require_once "auth.php";

requerirRol("admin");

$mensaje = "";
$tipoMensaje = "info";
$materiaEditar = null;

// ======================================
// PROCESAR FORMULARIOS
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $accion = $_POST["accion"] ?? "";

    // ==================================
    // REGISTRAR O ACTUALIZAR MATERIA
    // ==================================

    if ($accion === "registrar" || $accion === "actualizar") {

        $id = (int)($_POST["id_materia"] ?? 0);
        $nombre = trim($_POST["nombre"] ?? "");
        $idCarrera = (int)($_POST["id_carrera"] ?? 0);

        if ($nombre === "" || $idCarrera <= 0) {

            $mensaje = "Completa todos los campos obligatorios.";
            $tipoMensaje = "danger";

        } else {

            // Verificar que exista la carrera
            $stmt = $conexion->prepare(
                "SELECT id_carrera FROM carreras WHERE id_carrera = ?"
            );

            $stmt->bind_param("i", $idCarrera);
            $stmt->execute();

            $carreraExiste = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if (!$carreraExiste) {

                $mensaje = "La carrera seleccionada no existe.";
                $tipoMensaje = "danger";

            } else {

                // Evitar materias duplicadas dentro de una misma carrera
                $sqlDuplicado = "
                    SELECT id_materia
                    FROM materias
                    WHERE nombre = ?
                    AND id_carrera = ?
                    AND id_materia != ?
                ";

                $stmt = $conexion->prepare($sqlDuplicado);
                $stmt->bind_param("sii", $nombre, $idCarrera, $id);
                $stmt->execute();

                $duplicada = $stmt->get_result()->num_rows > 0;
                $stmt->close();

                if ($duplicada) {

                    $mensaje = "Esta materia ya está registrada en la carrera seleccionada.";
                    $tipoMensaje = "warning";

                } else {

                    if ($accion === "registrar") {

                        $sql = "
                            INSERT INTO materias (id_carrera, nombre)
                            VALUES (?, ?)
                        ";

                        $stmt = $conexion->prepare($sql);
                        $stmt->bind_param("is", $idCarrera, $nombre);

                        if ($stmt->execute()) {
                            header("Location: gestionar_materias.php?resultado=registrada");
                            exit;
                        } else {
                            $mensaje = "No fue posible registrar la materia.";
                            $tipoMensaje = "danger";
                        }

                        $stmt->close();

                    } else {

                        if ($id <= 0) {

                            $mensaje = "La materia seleccionada no es válida.";
                            $tipoMensaje = "danger";

                        } else {

                            $sql = "
                                UPDATE materias
                                SET nombre = ?, id_carrera = ?
                                WHERE id_materia = ?
                            ";

                            $stmt = $conexion->prepare($sql);
                            $stmt->bind_param("sii", $nombre, $idCarrera, $id);

                            if ($stmt->execute()) {
                                header("Location: gestionar_materias.php?resultado=actualizada");
                                exit;
                            } else {
                                $mensaje = "No fue posible actualizar la materia.";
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
    // ELIMINAR MATERIA
    // ==================================

    if ($accion === "eliminar") {

        $id = (int)($_POST["id_materia"] ?? 0);

        if ($id > 0) {

            $sqlComprobar = "
                SELECT COUNT(*) AS total
                FROM asesorias
                WHERE id_materia = ?
            ";

            $stmt = $conexion->prepare($sqlComprobar);
            $stmt->bind_param("i", $id);
            $stmt->execute();

            $resultado = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ((int)$resultado["total"] > 0) {

                header("Location: gestionar_materias.php?resultado=tiene_asesorias");
                exit;

            } else {

                $sqlEliminar = "
                    DELETE FROM materias
                    WHERE id_materia = ?
                ";

                $stmt = $conexion->prepare($sqlEliminar);
                $stmt->bind_param("i", $id);

                if ($stmt->execute()) {
                    header("Location: gestionar_materias.php?resultado=eliminada");
                    exit;
                } else {
                    header("Location: gestionar_materias.php?resultado=error");
                    exit;
                }

                $stmt->close();
            }

        } else {

            $mensaje = "La materia seleccionada no es válida.";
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
            $mensaje = "La materia se registró correctamente.";
            $tipoMensaje = "success";
            break;

        case "actualizada":
            $mensaje = "La materia se actualizó correctamente.";
            $tipoMensaje = "success";
            break;

        case "eliminada":
            $mensaje = "La materia se eliminó correctamente.";
            $tipoMensaje = "success";
            break;

        case "tiene_asesorias":
            $mensaje = "No se puede eliminar porque la materia tiene asesorías registradas.";
            $tipoMensaje = "warning";
            break;

        case "error":
            $mensaje = "Ocurrió un error al eliminar la materia.";
            $tipoMensaje = "danger";
            break;
    }
}

// ======================================
// CARGAR MATERIA PARA EDITAR
// ======================================

if (isset($_GET["editar"])) {

    $idEditar = (int)$_GET["editar"];

    if ($idEditar > 0) {

        $stmt = $conexion->prepare(
            "SELECT * FROM materias WHERE id_materia = ?"
        );

        $stmt->bind_param("i", $idEditar);
        $stmt->execute();

        $materiaEditar = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

// ======================================
// CONSULTAR CARRERAS
// ======================================

$carreras = $conexion->query("
    SELECT id_carrera, nombre
    FROM carreras
    ORDER BY nombre ASC
");

// ======================================
// CONSULTAR MATERIAS
// ======================================

$sqlMaterias = "
    SELECT
        m.id_materia,
        m.nombre AS materia,
        c.nombre AS carrera,
        m.id_carrera,
        COUNT(a.id_asesoria) AS total_asesorias
    FROM materias m
    INNER JOIN carreras c
        ON m.id_carrera = c.id_carrera
    LEFT JOIN asesorias a
        ON m.id_materia = a.id_materia
    GROUP BY
        m.id_materia,
        m.nombre,
        c.nombre,
        m.id_carrera
    ORDER BY c.nombre, m.nombre
";

$materias = $conexion->query($sqlMaterias);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestión de materias</title>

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
        <h2 class="fw-bold">Gestión de materias</h2>
        <p class="text-muted">
            Administra las materias y las carreras a las que pertenecen.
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
                        <?= $materiaEditar ? "Editar materia" : "Registrar materia" ?>
                    </h5>
                </div>

                <div class="card-body">

                    <form method="POST" action="gestionar_materias.php">

                        <input
                            type="hidden"
                            name="accion"
                            value="<?= $materiaEditar ? "actualizar" : "registrar" ?>"
                        >

                        <?php if ($materiaEditar): ?>

                            <input
                                type="hidden"
                                name="id_materia"
                                value="<?= (int)$materiaEditar["id_materia"] ?>"
                            >

                        <?php endif; ?>

                        <div class="mb-3">

                            <label class="form-label">Nombre de la materia</label>

                            <input
                                type="text"
                                name="nombre"
                                class="form-control"
                                maxlength="150"
                                placeholder="Ej. Programación web"
                                value="<?= htmlspecialchars($materiaEditar["nombre"] ?? "") ?>"
                                required
                            >

                        </div>

                        <div class="mb-3">

                            <label class="form-label">Carrera</label>

                            <select name="id_carrera" class="form-select" required>

                                <option value="">Selecciona una carrera</option>

                                <?php if ($carreras): ?>

                                    <?php while ($carrera = $carreras->fetch_assoc()): ?>

                                        <option
                                            value="<?= (int)$carrera["id_carrera"] ?>"
                                            <?= isset($materiaEditar["id_carrera"]) && (int)$materiaEditar["id_carrera"] === (int)$carrera["id_carrera"] ? "selected" : "" ?>
                                        >
                                            <?= htmlspecialchars($carrera["nombre"]) ?>
                                        </option>

                                    <?php endwhile; ?>

                                <?php endif; ?>

                            </select>

                        </div>

                        <button type="submit" class="btn btn-primary w-100">

                            <?= $materiaEditar ? "Guardar cambios" : "Registrar materia" ?>

                        </button>

                        <?php if ($materiaEditar): ?>

                            <a href="gestionar_materias.php" class="btn btn-secondary w-100 mt-2">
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
                    <h5 class="fw-bold mb-0">Materias registradas</h5>
                </div>

                <div class="card-body">

                    <?php if ($materias && $materias->num_rows > 0): ?>

                        <div class="table-responsive">

                            <table class="table table-hover align-middle">

                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Materia</th>
                                        <th>Carrera</th>
                                        <th>Asesorías</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php while ($fila = $materias->fetch_assoc()): ?>

                                        <tr>

                                            <td>
                                                <?= (int)$fila["id_materia"] ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($fila["materia"]) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($fila["carrera"]) ?>
                                            </td>

                                            <td>
                                                <span class="badge bg-info text-dark">
                                                    <?= (int)$fila["total_asesorias"] ?>
                                                </span>
                                            </td>

                                            <td>

                                                <div class="d-flex gap-1">

                                                    <a
                                                        href="gestionar_materias.php?editar=<?= (int)$fila["id_materia"] ?>"
                                                        class="btn btn-warning btn-sm"
                                                    >
                                                        Editar
                                                    </a>

                                                    <form
                                                        method="POST"
                                                        action="gestionar_materias.php"
                                                        onsubmit="return confirm('¿Estás seguro de eliminar esta materia?');"
                                                    >

                                                        <input type="hidden" name="accion" value="eliminar">

                                                        <input
                                                            type="hidden"
                                                            name="id_materia"
                                                            value="<?= (int)$fila["id_materia"] ?>"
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
                            Todavía no hay materias registradas.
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
