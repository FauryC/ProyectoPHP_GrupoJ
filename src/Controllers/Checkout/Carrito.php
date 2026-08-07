<?php

namespace Controllers\Checkout;

use Controllers\PublicController;
use Views\Renderer;
use Dao\Cart\Cart as CartDAO;
use Dao\Mnt\Libros as LibroDAO;
use Utilities\Cart\CartFns;
use Utilities\Csrf;
use Utilities\Html;
use Utilities\Security;
use Utilities\Site;

const CARRITO_VIEW = "checkout/carrito";
const CARRITO_VIEW_URI = "index.php?page=Checkout-Carrito";
const CARRITO_XSS_TOKEN = "cart_action";

class Carrito extends PublicController
{
    private $mensaje = "";
    private $error = "";

    public function run(): void
    {
        if ($this->isPostBack()) {
            $this->procesarAccion();
        }
        $this->mostrarVista();
    }

    private function estaLogueado(): bool
    {
        return Security::isLogged();
    }

    private function procesarAccion(): void
    {
        $tokenRecibido = $_POST["xssToken"] ?? "";
        $accion = $_POST["accion"] ?? "add"; // add | update | remove
        $tokenNamespace = ($accion === "add") ? "cart_add" : CARRITO_XSS_TOKEN;

        if (!Csrf::validar($tokenNamespace, $tokenRecibido)) {
            $this->error = "La sesión del formulario expiró, por favor intenta de nuevo.";
            return;
        }

        $productId = intval($_POST["productId"] ?? 0);
        $cantidad = intval($_POST["cantidad"] ?? 1);

        if ($productId <= 0) {
            $this->error = "Producto inválido.";
            return;
        }

        $libro = LibroDAO::getById($productId);
        if (!$libro || $libro["productStatus"] !== "ACT") {
            $this->error = "El producto no está disponible.";
            return;
        }

        $usercod = Security::getUserId();
        $anoncod = $this->estaLogueado() ? "" : CartFns::getAnonCartId();

        if ($accion === "remove") {
            if ($this->estaLogueado()) {
                CartDAO::eliminarItemUsuario($usercod, $productId);
            } else {
                CartDAO::eliminarItemAnon($anoncod, $productId);
            }
            Site::redirectTo(CARRITO_VIEW_URI);
            return;
        }

        if ($cantidad <= 0) {
            $this->error = "La cantidad debe ser mayor a 0.";
            return;
        }

        // Validar disponibilidad real antes de agregar/actualizar.
        $disponible = CartDAO::getStockDisponibleParaIdentidad($productId, $usercod, $anoncod);

        if ($accion === "update") {
            if ($cantidad > $disponible) {
                $this->error = "Solo hay $disponible unidades disponibles de \"" . Html::e($libro["productName"]) . "\".";
                return;
            }
            if ($this->estaLogueado()) {
                CartDAO::actualizarCantidadUsuario($usercod, $productId, $cantidad);
            } else {
                CartDAO::actualizarCantidadAnon($anoncod, $productId, $cantidad);
            }
            Site::redirectTo(CARRITO_VIEW_URI);
            return;
        }

        // accion === "add"
        if ($cantidad > $disponible) {
            $this->error = "Solo hay $disponible unidades disponibles de \"" . Html::e($libro["productName"]) . "\".";
            return;
        }

        if ($this->estaLogueado()) {
            CartDAO::agregarItemUsuario($usercod, $productId, $cantidad);
        } else {
            CartDAO::agregarItemAnon($anoncod, $productId, $cantidad);
        }
        Site::redirectTo(CARRITO_VIEW_URI);
    }

    private function mostrarVista(): void
    {
        $usercod = Security::getUserId();
        $registros = $this->estaLogueado()
            ? CartDAO::getItemsUsuario($usercod)
            : CartDAO::getItemsAnon(CartFns::getAnonCartId());

        $items = [];
        $total = 0.0;
        foreach ($registros as $row) {
            $subtotal = floatval($row["crrprc"]) * intval($row["crrctd"]);
            $total += $subtotal;
            $items[] = [
                "productId" => $row["productId"],
                "productName" => Html::e($row["productName"]),
                "productAuthor" => Html::e($row["productAuthor"]),
                "productImgUrl" => Html::e($row["productImgUrl"]),
                "crrctd" => $row["crrctd"],
                "crrprc" => number_format((float)$row["crrprc"], 2),
                "subtotal" => number_format($subtotal, 2),
                "agotado" => $row["productStatus"] !== "ACT",
            ];
        }

        $dataView = [];
        $dataView["items"] = $items;
        $dataView["hayItems"] = count($items) > 0;
        $dataView["total"] = number_format($total, 2);
        $dataView["mensaje"] = $this->mensaje;
        $dataView["error"] = $this->error;
        $dataView["xssToken"] = Csrf::generar(CARRITO_XSS_TOKEN);

        Renderer::render(CARRITO_VIEW, $dataView);
    }
}
