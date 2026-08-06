<?php

namespace Utilities;

/**
 * Utilidad de protección CSRF ("xssToken") reutilizable.
 * Sigue el mismo patrón usado en el ejemplo de referencia
 * (PeliculaForm): un token distinto por formulario/acción,
 * guardado en sesión bajo una llave propia, y comparado contra
 * el valor enviado en el campo oculto "xssToken" del POST.
 *
 * Uso típico dentro de un controlador:
 *   $token = Csrf::generar("libro_form");        // en la vista (GET)
 *   Csrf::validar("libro_form", $_POST["xssToken"] ?? ""); // en el POST
 */
class Csrf
{
    private static function sessionKey($formId)
    {
        return "CSRF_" . $formId;
    }

    // Genera un token nuevo, lo guarda en sesión y lo retorna
    // para que la vista lo coloque en un input hidden.
    public static function generar($formId)
    {
        $seed = random_int(100000, 999999);
        $token = hash("sha256", $formId . $seed . microtime(true));
        $_SESSION[self::sessionKey($formId)] = $token;
        return $token;
    }

    // Valida el token recibido contra el guardado en sesión.
    // Por seguridad, el token se invalida (un solo uso) después
    // de validarse, sin importar si fue válido o no.
    public static function validar($formId, $tokenRecibido)
    {
        $key = self::sessionKey($formId);
        $tokenSesion = $_SESSION[$key] ?? "";
        unset($_SESSION[$key]);

        if ($tokenRecibido === "" || $tokenSesion === "") {
            return false;
        }
        return hash_equals($tokenSesion, $tokenRecibido);
    }
}
