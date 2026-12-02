
<?php
require_once "conexion.php";
require_once "auth.php";

// Solo los alumnos pueden reservar
requerirRol("alumno");

// Aceptar únicamente solicitudes POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

// Obtener datos
$idAsesoria = isset($_POST["id_asesoria"])
    ? (int)$_POST["id_asesoria"]
    : 0;

$idUsuario = (int)$_SESSION["usuario"]["id_usuario"];

if ($idAsesoria <= 0) {
    header("Location: index.php?resultado=asesoria_invalida");
    exit;
}

try {
    // Iniciar transacción
    $conexion->begin_transaction();

    // Bloquear la asesoría mientras se verifica su disponibilidad
    $sql = "
        SELECT id_asesoria, fecha, cupo
        FROM asesorias
        WHERE id_asesoria = ?
        FOR UPDATE
    ";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $idAsesoria);
    $stmt->execute();

    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 0) {
        $stmt->close();
        $conexion->rollback();

        header("Location: index.php?resultado=asesoria_no_encontrada");
        exit;
    }

    $asesoria = $resultado->fetch_assoc();
    $stmt->close();

    // Verificar que la fecha no haya pasado
    if (strtotime($asesoria["fecha"]) < strtotime(date("Y-m-d"))) {
        $conexion->rollback();

        header("Location: detalle_asesoria.php?id=$idAsesoria&resultado=fecha_pasada");
        exit;
    }

    // Verificar si el alumno ya tiene una reservación confirmada
    $sql = "
        SELECT id_reservacion
        FROM reservaciones
        WHERE id_usuario = ?
        AND id_asesoria = ?
        AND estado = 'Confirmada'
        LIMIT 1
    ";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ii", $idUsuario, $idAsesoria);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $yaReservo = $resultado->num_rows > 0;

    $stmt->close();

    if ($yaReservo) {
        $conexion->rollback();

        header("Location: mis_reservaciones.php?resultado=duplicada");
        exit;
    }

    // Contar reservaciones confirmadas
    $sql = "
        SELECT COUNT(*) AS ocupados
        FROM reservaciones
        WHERE id_asesoria = ?
        AND estado = 'Confirmada'
    ";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $idAsesoria);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $ocupados = (int)$resultado->fetch_assoc()["ocupados"];

    $stmt->close();

    // Comprobar disponibilidad
    if ($ocupados >= (int)$asesoria["cupo"]) {
        $conexion->rollback();

        header("Location: detalle_asesoria.php?id=$idAsesoria&resultado=cupo_lleno");
        exit;
    }

    // Registrar reservación
    $sql = "
        INSERT INTO reservaciones (id_usuario, id_asesoria, estado)
        VALUES (?, ?, 'Confirmada')
    ";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ii", $idUsuario, $idAsesoria);
    $stmt->execute();

    $stmt->close();

    // Confirmar operación
    $conexion->commit();

    header("Location: mis_reservaciones.php?resultado=reservada");
    exit;

} catch (mysqli_sql_exception $e) {

    // Deshacer cambios si ocurrió un error
    $conexion->rollback();

    error_log("Error al reservar asesoría: " . $e->getMessage());

    header("Location: detalle_asesoria.php?id=$idAsesoria&resultado=error");
    exit;
}
