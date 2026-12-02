
<?php
require_once "conexion.php";
require_once "auth.php";

requerirRol("admin");

$mensaje = "";
$tipoMensaje = "info";
$modalidadEditar = null;

// ======================================
// PROCESAR FORMULARIOS
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $accion = $_POST["accion"] ?? "";

    // ==================================
    // REGISTRAR O ACTUALIZAR MODALIDAD
    // ==================================

    if ($accion === "registrar" || $accion === "actualizar") {

        $id = (int)($_POST["id_modalidad"] ?? 0);
        $nombre = trim($_POST["nombre"] ?? "");

        if ($nombre === "") {

            $mensaje = "Debes ingresar el nombre de la modalidad.";
            $tipoMensaje = "danger";

        } else {

            // Evitar modalidades duplicadas
            $sqlDuplicado = "
                SELECT id_modalidad
                FROM modalidades
                WHERE nombre = ?
                AND id_modalidad != ?
            ";

            $stmt = $conexion->prepare($sqlDuplicado);
            $stmt->bind_param("si", $nombre, $id);
            $stmt->execute();

            $duplicada = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if ($duplicada) {

                $mensaje = "Esta modalidad ya se encuentra registrada.";
                $tipoMensaje = "warning";

            } else {

                if ($accion === "registrar") {

                    $sql = "
                        INSERT INTO modalidades (nombre)
                        VALUES (?)
                    ";

                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("s", $nombre);

                    if ($stmt->execute()) {
                        header("Location: gestionar_modalidades.php?resultado=registrada");
                        exit;
                    } else {
                        $mensaje = "No fue posible registrar la modalidad.";
                        $tipoMensaje = "danger";
                    }

                    $stmt->close();

                } else {

                    if ($id <= 0) {

                        $mensaje = "La modalidad seleccionada no es válida.";
                        $tipoMensaje = "danger";

                    } else {

                        $sql = "
                            UPDATE modalidades
                            SET nombre = ?
                            WHERE id_modalidad = ?
                        ";

                        $stmt = $conexion->prepare($sql);
                        $stmt->bind_param("si", $nombre, $id);

                        if ($stmt->execute()) {
                            header("Location: gestionar_modalidades.php?resultado=actualizada");
                            exit;
                        } else {
                            $mensaje = "No fue posible actualizar la modalidad.";
                            $tipoMensaje = "danger";
                        }

                        $stmt->close();
                    }
                }
            }
        }
    }

    // ==================================
    // ELIMINAR MODALIDAD
    // ==================================

    if ($accion === "eliminar") {

        $id = (int)($_POST["id_modalidad"] ?? 0);

        if ($id > 0) {

            $sqlComprobar = "
                SELECT COUNT(*) AS total
                FROM asesorias
                WHERE id_modalidad = ?
            ";

            $stmt = $conexion->prepare($sqlComprobar);
            $stmt->bind_param("i", $id);
            $stmt->execute();

            $resultado = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ((int)$resultado["total"] > 0) {

                header("Location: gestionar_modalidades.php?resultado=tiene_asesorias");
                exit;

            } else {

                $sqlEliminar = "
                    DELETE FROM modalidades
                    WHERE id_modalidad = ?
                ";

                $stmt = $conexion->prepare($sqlEliminar);
                $stmt->bind_param("i", $id);

                if ($stmt->execute()) {
                    header("Location: gestionar_modalidades.php?resultado=eliminada");
                    exit;
                } else {
                    header("Location: gestionar_modalidades.php?resultado=error");
                    exit;
                }

                $stmt->close();
            }

        } else {

            $mensaje = "La modalidad seleccionada no es válida.";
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
            $mensaje = "La modalidad se registró correctamente.";
            $tipoMensaje = "success";
            break;

        case "actualizada":
            $mensaje = "La modalidad se actualizó correctamente.";
            $tipoMensaje = "success";
            break;

        case "eliminada":
            $mensaje = "La modalidad se eliminó correctamente.";
            $tipoMensaje = "success";
            break;

        case "tiene_asesorias":
            $mensaje = "No se puede eliminar porque tiene asesorías relacionadas.";
            $tipoMensaje = "warning";
            break;

        case "error":
            $mensaje = "Ocurrió un error al eliminar la modalidad.";
            $tipoMensaje = "danger";
            break;
    }
}

// ======================================
// CARGAR MODALIDAD PARA EDITAR
// ======================================

if (isset($_GET["editar"])) {

    $idEditar = (int)$_GET["editar"];

    if ($idEditar > 0) {

        $stmt = $conexion->prepare(
            "SELECT * FROM modalidades WHERE id_modalidad = ?"
        );

        $stmt->bind_param("i", $idEditar);
        $stmt->execute();

        $modalidadEditar = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

// ======================================
// CONSULTAR MODALIDADES
// ======================================

$sqlModalidades = "
    SELECT
        mo.id_modalidad,
        mo.nombre,
        COUNT(a.id_asesoria) AS total_asesorias
    FROM modalidades mo
    LEFT JOIN asesorias a
        ON mo.id_modalidad = a.id_modalidad
    GROUP BY
        mo.id_modalidad,
        mo.nombre
    ORDER BY mo.nombre ASC
";

$modalidades = $conexion->query($sqlModalidades);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestión de modalidades</title>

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

        <h2 class="fw-bold">Gestión de modalidades</h2>

        <p class="text-muted">
            Administra las modalidades disponibles para impartir asesorías.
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
                        <?= $modalidadEditar ? "Editar modalidad" : "Registrar modalidad" ?>
                    </h5>

                </div>

                <div class="card-body">

                    <form method="POST" action="gestionar_modalidades.php">

                        <input
                            type="hidden"
                            name="accion"
                            value="<?= $modalidadEditar ? "actualizar" : "registrar" ?>"
                        >

                        <?php if ($modalidadEditar): ?>

                            <input
                                type="hidden"
                                name="id_modalidad"
                                value="<?= (int)$modalidadEditar["id_modalidad"] ?>"
                            >

                        <?php endif; ?>

                        <div class="mb-3">

                            <label class="form-label">Nombre de la modalidad</label>

                            <input
                                type="text"
                                name="nombre"
                                class="form-control"
                                maxlength="100"
                                placeholder="Ej. Presencial o Virtual"
                                value="<?= htmlspecialchars($modalidadEditar["nombre"] ?? "") ?>"
                                required
                            >

                        </div>

                        <button type="submit" class="btn btn-primary w-100">

                            <?= $modalidadEditar ? "Guardar cambios" : "Registrar modalidad" ?>

                        </button>

                        <?php if ($modalidadEditar): ?>

                            <a href="gestionar_modalidades.php" class="btn btn-secondary w-100 mt-2">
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

                    <h5 class="fw-bold mb-0">Modalidades registradas</h5>

                </div>

                <div class="card-body">

                    <?php if ($modalidades && $modalidades->num_rows > 0): ?>

                        <div class="table-responsive">

                            <table class="table table-hover align-middle">

                                <thead class="table-light">

                                    <tr>
                                        <th>ID</th>
                                        <th>Modalidad</th>
                                        <th>Asesorías</th>
                                        <th>Acciones</th>
                                    </tr>

                                </thead>

                                <tbody>

                                    <?php while ($fila = $modalidades->fetch_assoc()): ?>

                                        <tr>

                                            <td>
                                                <?= (int)$fila["id_modalidad"] ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($fila["nombre"]) ?>
                                            </td>

                                            <td>
                                                <span class="badge bg-info text-dark">
                                                    <?= (int)$fila["total_asesorias"] ?>
                                                </span>
                                            </td>

                                            <td>

                                                <div class="d-flex gap-1">

                                                    <a
                                                        href="gestionar_modalidades.php?editar=<?= (int)$fila["id_modalidad"] ?>"
                                                        class="btn btn-warning btn-sm"
                                                    >
                                                        Editar
                                                    </a>

                                                    <form
                                                        method="POST"
                                                        action="gestionar_modalidades.php"
                                                        onsubmit="return confirm('¿Estás seguro de eliminar esta modalidad?');"
                                                    >

                                                        <input type="hidden" name="accion" value="eliminar">

                                                        <input
                                                            type="hidden"
                                                            name="id_modalidad"
                                                            value="<?= (int)$fila["id_modalidad"] ?>"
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
                            Todavía no hay modalidades registradas.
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
