
<?php
require_once "conexion.php";
require_once "auth.php";

requerirRol("asesor");

$correo = $_SESSION["usuario"]["correo"] ?? "";

if ($correo === "") {
    die("No se pudo identificar la cuenta del asesor.");
}

// Solo se permite cancelar mediante POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: panel_asesor.php");
    exit;
}

// Validar token CSRF
$token = $_SESSION["token_asesoria"] ?? "";
$tokenEnviado = $_POST["token"] ?? "";

if ($token === "" || !hash_equals($token, $tokenEnviado)) {
    header("Location: panel_asesor.php?cancelacion=token");
    exit;
}

$idAsesoria = (int)($_POST["id_asesoria"] ?? 0);

if ($idAsesoria <= 0) {
    header("Location: panel_asesor.php?cancelacion=error");
    exit;
}

// Obtener el asesor relacionado con la cuenta
$stmt = $conexion->prepare(
    "SELECT id_asesor
     FROM asesores
     WHERE correo = ?
     LIMIT 1"
);

$stmt->bind_param("s", $correo);
$stmt->execute();

$asesor = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$asesor) {
    die("No se encontró el registro del asesor.");
}

$idAsesor = (int)$asesor["id_asesor"];

// Verificar que la asesoría sea propia y futura
$stmt = $conexion->prepare(
    "SELECT id_asesoria
     FROM asesorias
     WHERE id_asesoria = ?
       AND id_asesor = ?
       AND fecha >= CURDATE()
     LIMIT 1"
);

$stmt->bind_param("ii", $idAsesoria, $idAsesor);
$stmt->execute();

$asesoria = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$asesoria) {
    header("Location: panel_asesor.php?cancelacion=no_encontrada");
    exit;
}

// Verificar si existen reservaciones relacionadas
$stmt = $conexion->prepare(
    "SELECT COUNT(*) AS total
     FROM reservaciones
     WHERE id_asesoria = ?"
);

$stmt->bind_param("i", $idAsesoria);
$stmt->execute();

$totalReservaciones = (int)$stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// No eliminar asesorías con historial de reservaciones
if ($totalReservaciones > 0) {
    header("Location: panel_asesor.php?cancelacion=con_reservaciones");
    exit;
}

// Eliminar únicamente la asesoría propia sin reservaciones
$stmt = $conexion->prepare(
    "DELETE FROM asesorias
     WHERE id_asesoria = ?
       AND id_asesor = ?"
);

$stmt->bind_param("ii", $idAsesoria, $idAsesor);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    $resultado = "correcta";
} else {
    $resultado = "error";
}

$stmt->close();

header("Location: panel_asesor.php?cancelacion=" . $resultado);
exit;
?>
