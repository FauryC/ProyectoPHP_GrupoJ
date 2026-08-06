<?php
namespace Controllers;

use Dao\Security\Bitacora;
use Dao\Security\TipoEvento;

class NoAuth extends PublicController
{
    public function run() :void
    {
        if (\Utilities\Security::isLogged()){
            Bitacora::registrar(
                \Utilities\Security::getUserId(),
                \Utilities\Context::getContextByKey("request_uri"),
                "Intento de acceso no autorizado",
                TipoEvento::SEGURIDAD
            );
            if (\Utilities\Context::getContextByKey("PRIVATE_LAYOUT") !== "") {
                \Views\Renderer::render(
                    "noauth",
                    array(),
                    \Utilities\Context::getContextByKey("PRIVATE_LAYOUT")
                );
            } else {
                \Views\Renderer::render("noauth", array());
            }
        } else {
            \Views\Renderer::render("noauth", array());
        }
    }
}
?>
