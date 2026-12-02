<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
|--------------------------------------------------------------------------
| Comprobar si existe una sesión
|--------------------------------------------------------------------------
*/

function usuarioAutenticado(): bool
{
    return isset($_SESSION["usuario"]);
}

/*
|--------------------------------------------------------------------------
| Obtener el rol del usuario
|--------------------------------------------------------------------------
*/

function obtenerRol(): ?string
{
    return $_SESSION["usuario"]["rol"] ?? null;
}

/*
|--------------------------------------------------------------------------
| Proteger páginas que requieren iniciar sesión
|--------------------------------------------------------------------------
*/

function requerirLogin(): void
{
    if (!usuarioAutenticado()) {
        header("Location: login.php");
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| Proteger páginas por rol
|--------------------------------------------------------------------------
*/

function requerirRol(string $rol): void
{
    requerirLogin();

    if (obtenerRol() !== $rol) {
        http_response_code(403);

        exit("No tienes permisos para acceder a esta página.");
    }
}