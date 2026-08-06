<?php
namespace Controllers\Sec;

use Dao\Security\Bitacora;
use Dao\Security\TipoEvento;

class Logout extends \Controllers\PublicController
{
    public function run():void
    {
        $usercod = \Utilities\Security::getUserId();
        if ($usercod > 0) {
            Bitacora::registrar(
                $usercod,
                self::class,
                "Cierre de sesión",
                TipoEvento::INFO
            );
        }

        \Utilities\Security::logout();
        // Limpieza completa de la sesión (no solo la llave "login")
        // para no dejar remanentes de contexto de otro usuario.
        $_SESSION = array();
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                "",
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        session_destroy();

        \Utilities\Site::redirectTo("index.php");
    }
}
