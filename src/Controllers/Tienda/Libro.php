<?php

namespace Controllers\Tienda;

use Controllers\PublicController;
use Views\Renderer;
use Dao\Mnt\Libros as LibroDAO;
use Dao\Cart\Cart as CartDAO;
use Utilities\Csrf;
use Utilities\Html;
use Utilities\Site;

const LIBRO_DETALLE_VIEW = "tienda/libro_detalle";
const LIBRO_CARRITO_XSS_TOKEN = "cart_add";

class Libro extends PublicController
{
    public function run(): void
    {
        $productId = intval($_GET["id"] ?? 0);
        if ($productId <= 0) {
            Site::redirectTo("index.php?page=Tienda-Catalogo");
            return;
        }

        $libroFromDb = LibroDAO::getById($productId);
        if (!$libroFromDb || $libroFromDb["productStatus"] !== "ACT") {
            Site::redirectTo("index.php?page=Tienda-Catalogo");
            return;
        }

        // Stock real disponible: descuenta lo que ya está reservado
        // en carritos activos (autorizados y anónimos vigentes).
        $disponible = CartDAO::getProductoDisponible($productId);
        $stockReal = isset($disponible[$productId])
            ? max(0, intval($disponible[$productId]["productStock"]))
            : 0;

        $dataView = [
            "productId" => $libroFromDb["productId"],
            "productName" => Html::e($libroFromDb["productName"]),
            "productAuthor" => Html::e($libroFromDb["productAuthor"]),
            "productISBN" => Html::e($libroFromDb["productISBN"]),
            "productPublisher" => Html::e($libroFromDb["productPublisher"]),
            "productCategory" => Html::e($libroFromDb["productCategory"]),
            "productDescription" => Html::e($libroFromDb["productDescription"]),
            "productPrice" => number_format((float)$libroFromDb["productPrice"], 2),
            "productImgUrl" => Html::e($libroFromDb["productImgUrl"]),
            "stockDisponible" => $stockReal,
            "hayStock" => $stockReal > 0,
            "xssToken" => Csrf::generar(LIBRO_CARRITO_XSS_TOKEN),
        ];

        Renderer::render(LIBRO_DETALLE_VIEW, $dataView);
    }
}
