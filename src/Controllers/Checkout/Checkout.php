<?php

namespace Controllers\Checkout;

use Controllers\PrivateController;
use Dao\Cart\Cart as CartDAO;
use Dao\Pagos\Transacciones;
use Utilities\Context;
use Utilities\Security;
use Utilities\Site;

class Checkout extends PrivateController
{
    public function run(): void
    {
        $usercod = Security::getUserId();
        $items = CartDAO::getItemsUsuario($usercod);

        if (count($items) === 0) {
            Site::redirectToWithMsg(
                "index.php?page=Checkout-Carrito",
                "Tu carrito está vacío, agrega libros antes de continuar."
            );
            return;
        }

        $viewData = array();
        if ($this->isPostBack()) {
            $this->iniciarPago($usercod, $items);
            return;
        }

        \Views\Renderer::render("paypal/checkout", $viewData);
    }

    private function iniciarPago($usercod, array $items): void
    {
        $returnUrl = $this->buildUrl("Checkout_Accept");
        $cancelUrl = $this->buildUrl("Checkout_Error");

        $PayPalOrder = new \Utilities\PayPal\PayPalOrder(
            "order-" . $usercod . "-" . time(),
            $cancelUrl,
            $returnUrl
        );

        $total = 0.0;
        foreach ($items as $item) {
            $precio = (float) $item["crrprc"];
            $cantidad = (int) $item["crrctd"];
            $total += $precio * $cantidad;

            $PayPalOrder->addItem(
                $item["productName"],
                $item["productAuthor"],
                (string) $item["productId"],
                $precio,
                0,
                $cantidad,
                "PHYSICAL_GOODS"
            );
        }

        $PayPalRestApi = new \Utilities\PayPal\PayPalRestApi(
            Context::getContextByKey("PAYPAL_CLIENT_ID"),
            Context::getContextByKey("PAYPAL_CLIENT_SECRET")
        );
        $PayPalRestApi->getAccessToken();
        $response = $PayPalRestApi->createOrder($PayPalOrder);

        if (!isset($response->id)) {
            Site::redirectToWithMsg(
                "index.php?page=Checkout-Carrito",
                "No se pudo iniciar el pago con PayPal, intenta de nuevo."
            );
            return;
        }

        // Se crea la transacción en estado PENDIENTE ANTES de mandar
        // al usuario a PayPal, para no perder el rastro si nunca
        // regresa (abandona el pago, cierra la pestaña, etc.).
        // El detalle se guarda YA MISMO (snapshot exacto de lo que
        // se envió a PayPal), para que si el carrito cambia mientras
        // el usuario está en el sitio de PayPal, la transacción no
        // se vea afectada por ese cambio.
        $trxcod = Transacciones::crear($usercod, $total, $response->id);
        foreach ($items as $item) {
            Transacciones::agregarDetalle(
                $trxcod,
                $item["productId"],
                $item["crrctd"],
                $item["crrprc"]
            );
        }

        $_SESSION["orderid"] = $response->id;
        $_SESSION["trxcod"] = $trxcod;

        foreach ($response->links as $link) {
            if ($link->rel == "approve") {
                Site::redirectTo($link->href);
            }
        }
        die();
    }

    private function buildUrl(string $page): string
    {
        $scheme = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https" : "http";
        $host = $_SERVER["HTTP_HOST"] ?? "localhost";
        $baseDir = rtrim(Context::getContextByKey("BASE_DIR"), "/");
        return "$scheme://$host$baseDir/index.php?page=$page";
    }
}
