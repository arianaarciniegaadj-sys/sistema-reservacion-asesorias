
<?php
require_once "conexion.php";
require_once "auth.php";

// Solo los alumnos pueden cancelar reservaciones
requerirRol("alumno");

// Aceptar únicamente solicitudes POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: mis_reservaciones.php");
    exit;
}

// Obtener el ID de la reservación
$idReservacion = isset($_POST["id_reservacion"])
    ? (int)$_POST["id_reservacion"]
    : 0;

$idUsuario = (int)$_SESSION["usuario"]["id_usuario"];

// Validar el ID
if ($idReservacion <= 0) {
    header("Location: mis_reservaciones.php?resultado=reservacion_invalida");
    exit;
}

try {
    // Actualizar únicamente si la reservación pertenece al alumno,
    // está confirmada y la asesoría todavía no ha pasado.
    $sql = "
        UPDATE reservaciones r
        INNER JOIN asesorias a
            ON r.id_asesoria = a.id_asesoria
        SET r.estado = 'Cancelada'
        WHERE r.id_reservacion = ?
        AND r.id_usuario = ?
        AND r.estado = 'Confirmada'
        AND a.fecha >= CURDATE()
    ";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ii", $idReservacion, $idUsuario);
    $stmt->execute();

    $filasActualizadas = $stmt->affected_rows;

    $stmt->close();

    if ($filasActualizadas > 0) {
        header("Location: mis_reservaciones.php?resultado=cancelada");
    } else {
        header("Location: mis_reservaciones.php?resultado=no_cancelada");
    }

    exit;

} catch (mysqli_sql_exception $e) {

    error_log("Error al cancelar reservación: " . $e->getMessage());

    header("Location: mis_reservaciones.php?resultado=error");
    exit;
}
