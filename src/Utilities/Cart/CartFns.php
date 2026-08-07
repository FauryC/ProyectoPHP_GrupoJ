<?php 
namespace Utilities\Cart;

class CartFns {

    public static function getAuthTimeDelta()
    {
        return 21600; // 6 * 60 * 60; // horas * minutos * segundo
        // No puede ser mayor a 34 días
    }

    public static function getUnAuthTimeDelta()
    {
        return 600 ;// 10 * 60; //h , m, s
        // No puede ser mayor a 34 días
    }

    const ANON_CART_SESSION_KEY = "anoncod";

    // Obtiene (o crea) el identificador de carrito anónimo de este
    // visitante. Se guarda dentro de la sesión de PHP ($_SESSION),
    // NO en una cookie propia: así el carrito anónimo depende
    // únicamente de la cookie de sesión (PHPSESSID) que la propia
    // app ya usa para el login, en vez de tener su propia cookie.
    //
    // Nota: se guarda como un valor dentro de $_SESSION (no se usa
    // session_id() directamente) porque session_id() cambia cuando
    // se llama session_regenerate_id() (p.ej. al iniciar sesión, para
    // evitar session fixation) y el valor en $_SESSION sí se conserva
    // a través de esa regeneración.
    public static function getAnonCartId(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (!isset($_SESSION[self::ANON_CART_SESSION_KEY]) || $_SESSION[self::ANON_CART_SESSION_KEY] === "") {
            $_SESSION[self::ANON_CART_SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::ANON_CART_SESSION_KEY];
    }

    public static function clearAnonCartId(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION[self::ANON_CART_SESSION_KEY]);
        }
    }
}

?>
