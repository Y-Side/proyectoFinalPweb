<?php

declare(strict_types=1);

/**
 * Protección CSRF para los formularios.
 *
 * La página debe llamar a session_start() antes de usar estas funciones.
 * Se usa un único token por sesión, que se reutiliza en todos los formularios.
 */

/**
 * Devuelve el token CSRF de la sesión y lo crea si todavía no existe.
 */
function generateCsrfToken(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Comprueba que el token recibido coincide con el de la sesión.
 */
function validateCsrfToken(string $token): bool
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $token === '') {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}
