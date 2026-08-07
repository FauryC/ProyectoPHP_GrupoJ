<?php

namespace Controllers\Checkout;

use Controllers\PublicController;
use Dao\Pagos\Transacciones;
use Dao\Security\Bitacora;
use Dao\Security\TipoEvento;
use Utilities\Security;

class Error extends PublicController
{
    public function run(): void
    {
        $trxcod = $_SESSION["trxcod"] ?? 0;

        if ($trxcod > 0) {
            Transacciones::actualizarEstado($trxcod, Transacciones::FALLIDA);
            Bitacora::registrar(
                Security::getUserId(),
                self::class,
                "Pago cancelado/rechazado por el usuario (trxcod=$trxcod)",
                TipoEvento::NEGOCIO
            );
        }

        unset($_SESSION["orderid"]);
        unset($_SESSION["trxcod"]);

        \Views\Renderer::render("paypal/error", array());
    }
}
