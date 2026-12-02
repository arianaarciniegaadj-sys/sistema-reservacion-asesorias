<?php

require_once "auth.php";

/* Eliminar los datos de la sesión */

$_SESSION = [];

/* Destruir la sesión */

if (ini_get("session.use_cookies")) {

    $parametros = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $parametros["path"],
        $parametros["domain"],
        $parametros["secure"],
        $parametros["httponly"]
    );

}

session_destroy();

/* Regresar al inicio */

header("Location: index.php");
exit;