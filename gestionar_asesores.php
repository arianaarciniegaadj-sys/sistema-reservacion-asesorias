
<?php
require_once "conexion.php";
require_once "auth.php";

requerirRol("admin");

$mensaje = "";
$tipoMensaje = "info";
$asesorEditar = null;

// ======================================
// PROCESAR ACCIONES
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $accion = $_POST["accion"] ?? "";

    // ==================================
    // REGISTRAR ASESOR
    // ==================================

    if ($accion === "registrar" || $accion === "actualizar") {

        $id = (int)($_POST["id_asesor"] ?? 0);
        $nombre = trim($_POST["nombre"] ?? "");
        $correo = trim($_POST["correo"] ?? "");
        $telefono = trim($_POST["telefono"] ?? "");

        if ($nombre === "" || $correo === "") {
            $mensaje = "El nombre y el correo son obligatorios.";
            $tipoMensaje = "danger";

        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $mensaje = "Ingresa un correo electrónico válido.";
            $tipoMensaje = "danger";

        } else {

            // Comprobar si el correo ya está registrado
            $sqlDuplicado = "
                SELECT id_asesor
                FROM asesores
                WHERE correo = ?
                AND id_asesor != ?
            ";

            $stmt = $conexion->prepare($sqlDuplicado);
            $stmt->bind_param("si", $correo, $id);
            $stmt->execute();

            $duplicado = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if ($duplicado) {
                $mensaje = "Ya existe un asesor registrado con ese correo.";
                $tipoMensaje = "danger";

            } else {

                if ($accion === "registrar") {

                    $sql = "
                        INSERT INTO asesores (nombre, correo, telefono)
                        VALUES (?, ?, ?)
                    ";

                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("sss", $nombre, $correo, $telefono);

                    if ($stmt->execute()) {
                        header("Location: gestionar_asesores.php?resultado=registrado");
                        exit;
                    } else {
                        $mensaje = "No fue posible registrar al asesor.";
                        $tipoMensaje = "danger";
                    }

                    $stmt->close();

                } else {

                    if ($id <= 0) {
                        $mensaje = "El asesor seleccionado no es válido.";
                        $tipoMensaje = "danger";

                    } else {

                        $sql = "
                            UPDATE asesores
                            SET nombre = ?, correo = ?, telefono = ?
                            WHERE id_asesor = ?
                        ";

                        $stmt = $conexion->prepare($sql);
                        $stmt->bind_param("sssi", $nombre, $correo, $telefono, $id);

                        if ($stmt->execute()) {
                            header("Location: gestionar_asesores.php?resultado=actualizado");
                            exit;
                        } else {
                            $mensaje = "No fue posible actualizar al asesor.";
                            $tipoMensaje = "danger";
                        }

                        $stmt->close();
                    }
                }
            }
        }
    }

    // ==================================
    // ELIMINAR ASESOR
    // ==================================

    if ($accion === "eliminar") {

        $id = (int)($_POST["id_asesor"] ?? 0);

        if ($id > 0) {

            // Comprobar si tiene asesorías asignadas
            $sqlComprobar = "
                SELECT COUNT(*) AS total
                FROM asesorias
                WHERE id_asesor = ?
            ";

            $stmt = $conexion->prepare($sqlComprobar);
            $stmt->bind_param("i", $id);
            $stmt->execute();

            $resultado = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ((int)$resultado["total"] > 0) {

                header("Location: gestionar_asesores.php?resultado=tiene_asesorias");
                exit;

            } else {

                $sqlEliminar = "
                    DELETE FROM asesores
                    WHERE id_asesor = ?
                ";

                $stmt = $conexion->prepare($sqlEliminar);
                $stmt->bind_param("i", $id);

                if ($stmt->execute()) {
                    header("Location: gestionar_asesores.php?resultado=eliminado");
                    exit;
                } else {
                    header("Location: gestionar_asesores.php?resultado=error");
                    exit;
                }

                $stmt->close();
            }

        } else {
            $mensaje = "El asesor seleccionado no es válido.";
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
            $mensaje = "El asesor se registró correctamente.";
            $tipoMensaje = "success";
            break;

        case "actualizado":
            $mensaje = "Los datos del asesor se actualizaron correctamente.";
            $tipoMensaje = "success";
            break;

        case "eliminado":
            $mensaje = "El asesor se eliminó correctamente.";
            $tipoMensaje = "success";
            break;

        case "tiene_asesorias":
            $mensaje = "No se puede eliminar este asesor porque tiene asesorías registradas.";
            $tipoMensaje = "warning";
            break;

        case "error":
            $mensaje = "Ocurrió un error al intentar eliminar al asesor.";
            $tipoMensaje = "danger";
            break;
    }
}

// ======================================
// CARGAR ASESOR PARA EDITAR
// ======================================

if (isset($_GET["editar"])) {

    $idEditar = (int)$_GET["editar"];

    if ($idEditar > 0) {

        $sqlEditar = "
            SELECT *
            FROM asesores
            WHERE id_asesor = ?
        ";

        $stmt = $conexion->prepare($sqlEditar);
        $stmt->bind_param("i", $idEditar);
        $stmt->execute();

        $asesorEditar = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$asesorEditar) {
            $mensaje = "No se encontró el asesor seleccionado.";
            $tipoMensaje = "warning";
        }
    }
}

// ======================================
// CONSULTAR ASESORES
// ======================================

$sqlAsesores = "
    SELECT
        ase.id_asesor,
        ase.nombre,
        ase.correo,
        ase.telefono,
        COUNT(a.id_asesoria) AS total_asesorias
    FROM asesores ase
    LEFT JOIN asesorias a
        ON ase.id_asesor = a.id_asesor
    GROUP BY
        ase.id_asesor,
        ase.nombre,
        ase.correo,
        ase.telefono
    ORDER BY ase.nombre ASC
";

$asesores = $conexion->query($sqlAsesores);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestión de asesores</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<!-- ======================================
     NAVBAR
====================================== -->

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">

    <div class="container">

        <a class="navbar-brand fw-bold" href="panel_admin.php">
            Sistema de Asesorías
        </a>

        <div class="d-flex align-items-center gap-2">

            <a href="panel_admin.php" class="btn btn-outline-light btn-sm">
                Panel principal
            </a>

            <a href="logout.php" class="btn btn-outline-light btn-sm">
                Cerrar sesión
            </a>

        </div>

    </div>

</nav>

<!-- ======================================
     CONTENIDO
====================================== -->

<main class="container py-4">

    <div class="mb-4">

        <h2 class="fw-bold">Gestión de asesores</h2>

        <p class="text-muted">
            Registra, consulta, modifica y elimina la información de los asesores.
        </p>

    </div>

    <!-- MENSAJES -->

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

                        <?= $asesorEditar ? "Editar asesor" : "Registrar asesor" ?>

                    </h5>

                </div>

                <div class="card-body">

                    <form method="POST" action="gestionar_asesores.php">

                        <input
                            type="hidden"
                            name="accion"
                            value="<?= $asesorEditar ? "actualizar" : "registrar" ?>"
                        >

                        <?php if ($asesorEditar): ?>

                            <input
                                type="hidden"
                                name="id_asesor"
                                value="<?= (int)$asesorEditar["id_asesor"] ?>"
                            >

                        <?php endif; ?>

                        <div class="mb-3">

                            <label class="form-label">Nombre completo</label>

                            <input
                                type="text"
                                name="nombre"
                                class="form-control"
                                maxlength="150"
                                placeholder="Nombre del asesor"
                                value="<?= htmlspecialchars($asesorEditar["nombre"] ?? "") ?>"
                                required
                            >

                        </div>

                        <div class="mb-3">

                            <label class="form-label">Correo electrónico</label>

                            <input
                                type="email"
                                name="correo"
                                class="form-control"
                                maxlength="150"
                                placeholder="asesor@correo.com"
                                value="<?= htmlspecialchars($asesorEditar["correo"] ?? "") ?>"
                                required
                            >

                        </div>

                        <div class="mb-3">

                            <label class="form-label">Teléfono</label>

                            <input
                                type="text"
                                name="telefono"
                                class="form-control"
                                maxlength="20"
                                placeholder="Número telefónico"
                                value="<?= htmlspecialchars($asesorEditar["telefono"] ?? "") ?>"
                            >

                        </div>

                        <button type="submit" class="btn btn-primary w-100">

                            <?= $asesorEditar ? "Guardar cambios" : "Registrar asesor" ?>

                        </button>

                        <?php if ($asesorEditar): ?>

                            <a href="gestionar_asesores.php" class="btn btn-secondary w-100 mt-2">
                                Cancelar edición
                            </a>

                        <?php endif; ?>

                    </form>

                </div>

            </div>

        </div>

        <!-- TABLA DE ASESORES -->

        <div class="col-lg-8">

            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white py-3">

                    <h5 class="fw-bold mb-0">Asesores registrados</h5>

                </div>

                <div class="card-body">

                    <?php if ($asesores && $asesores->num_rows > 0): ?>

                        <div class="table-responsive">

                            <table class="table table-hover align-middle">

                                <thead class="table-light">

                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Correo</th>
                                        <th>Teléfono</th>
                                        <th>Asesorías</th>
                                        <th>Acciones</th>
                                    </tr>

                                </thead>

                                <tbody>

                                    <?php while ($fila = $asesores->fetch_assoc()): ?>

                                        <tr>

                                            <td>
                                                <?= (int)$fila["id_asesor"] ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($fila["nombre"]) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($fila["correo"]) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($fila["telefono"] ?? "") ?>
                                            </td>

                                            <td>
                                                <span class="badge bg-info text-dark">
                                                    <?= (int)$fila["total_asesorias"] ?>
                                                </span>
                                            </td>

                                            <td>

                                                <div class="d-flex gap-1">

                                                    <a
                                                        href="gestionar_asesores.php?editar=<?= (int)$fila["id_asesor"] ?>"
                                                        class="btn btn-warning btn-sm"
                                                    >
                                                        Editar
                                                    </a>

                                                    <form
                                                        method="POST"
                                                        action="gestionar_asesores.php"
                                                        onsubmit="return confirm('¿Estás seguro de eliminar este asesor?');"
                                                    >

                                                        <input type="hidden" name="accion" value="eliminar">

                                                        <input
                                                            type="hidden"
                                                            name="id_asesor"
                                                            value="<?= (int)$fila["id_asesor"] ?>"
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
                            Todavía no hay asesores registrados.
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
