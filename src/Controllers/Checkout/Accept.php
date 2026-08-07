<?php

namespace Controllers\Checkout;

use Controllers\PrivateController;
use Dao\Cart\Cart as CartDAO;
use Dao\Mnt\Libros as LibroDAO;
use Dao\Pagos\Transacciones;
use Dao\Security\Bitacora;
use Dao\Security\TipoEvento;
use Utilities\Context;
use Utilities\Security;

class Accept extends PrivateController
{
    public function run(): void
    {
        $dataview = array();
        $usercod = Security::getUserId();

        $token = $_GET["token"] ?? "";
        $sessionToken = $_SESSION["orderid"] ?? "";
        $trxcod = $_SESSION["trxcod"] ?? 0;

        if ($token === "" || $token !== $sessionToken || $trxcod <= 0) {
            $dataview["orderjson"] = "No hay una orden de pago válida para confirmar.";
            \Views\Renderer::render("paypal/accept", $dataview);
            return;
        }

        // La transacción DEBE pertenecer al usuario logueado; si no,
        // alguien está intentando confirmar el pago de otra persona.
        if (!Transacciones::perteneceAUsuario($trxcod, $usercod)) {
            Bitacora::registrar(
                $usercod,
                self::class,
                "Intento de confirmar una transacción ajena (trxcod=$trxcod)",
                TipoEvento::SEGURIDAD
            );
            $dataview["orderjson"] = "Esta orden no pertenece a tu cuenta.";
            \Views\Renderer::render("paypal/accept", $dataview);
            return;
        }

        $PayPalRestApi = new \Utilities\PayPal\PayPalRestApi(
            Context::getContextByKey("PAYPAL_CLIENT_ID"),
            Context::getContextByKey("PAYPAL_CLIENT_SECRET")
        );
        $result = $PayPalRestApi->captureOrder($sessionToken);

        $pagoCompletado = isset($result->status) && $result->status === "COMPLETED";

        if ($pagoCompletado) {
            $this->finalizarCompra($usercod, $trxcod);
            $dataview["orderjson"] = "¡Gracias por tu compra! Tu pago fue procesado correctamente.";
        } else {
            Transacciones::actualizarEstado($trxcod, Transacciones::FALLIDA);
            Bitacora::registrar(
                $usercod,
                self::class,
                "Pago no completado por PayPal (trxcod=$trxcod)",
                TipoEvento::ERROR,
                json_encode($result)
            );
            $dataview["orderjson"] = "El pago no pudo completarse. Por favor intenta de nuevo.";
        }

        unset($_SESSION["orderid"]);
        unset($_SESSION["trxcod"]);

        \Views\Renderer::render("paypal/accept", $dataview);
    }

    private function finalizarCompra($usercod, $trxcod): void
    {
        // El detalle ya fue guardado como snapshot al iniciar el pago
        // (Checkout::iniciarPago), así que aquí solo se descuenta el
        // stock real y se limpia el carrito actual del usuario.
        $detalle = Transacciones::getDetalleByTransaccion($trxcod);

        foreach ($detalle as $linea) {
            LibroDAO::descontarStock($linea["productId"], $linea["detctd"]);
        }

        Transacciones::actualizarEstado($trxcod, Transacciones::COMPLETADA);
        CartDAO::vaciarCarritoUsuario($usercod);

        Bitacora::registrar(
            $usercod,
            self::class,
            "Compra completada (trxcod=$trxcod)",
            TipoEvento::NEGOCIO
        );
    }
}
