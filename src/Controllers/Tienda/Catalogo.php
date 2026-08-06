<?php

namespace Controllers\Tienda;

use Controllers\PublicController;
use Views\Renderer;
use Dao\Mnt\Libros as LibroDAO;
use Utilities\Html;
use Utilities\Paging;

const CATALOGO_VIEW = "tienda/catalogo";
const CATALOGO_VIEW_URI = "index.php?page=Tienda-Catalogo";
const CATALOGO_ITEMS_PER_PAGE = 9;

class Catalogo extends PublicController
{
    public function run(): void
    {
        $texto = trim($_GET["q"] ?? "");
        $categoria = trim($_GET["cat"] ?? "");
        $pageNum = max(1, intval($_GET["pageNum"] ?? 1));

        $total = LibroDAO::contarActivos($texto, $categoria);
        $registros = LibroDAO::buscarActivos($texto, $categoria, $pageNum, CATALOGO_ITEMS_PER_PAGE);

        $libros = [];
        foreach ($registros as $row) {
            $libros[] = [
                "productId" => $row["productId"],
                "productName" => Html::e($row["productName"]),
                "productAuthor" => Html::e($row["productAuthor"]),
                "productCategory" => Html::e($row["productCategory"]),
                "productPrice" => number_format((float)$row["productPrice"], 2),
                "productImgUrl" => Html::e($row["productImgUrl"]),
                "disponible" => $row["productStock"] > 0,
            ];
        }

        $categorias = [];
        foreach (LibroDAO::getCategorias() as $cat) {
            $categorias[] = [
                "valor" => Html::e($cat["productCategory"]),
                "seleccionada" => ($cat["productCategory"] === $categoria) ? "selected" : "",
            ];
        }

        $urlBase = CATALOGO_VIEW_URI
            . "&q=" . urlencode($texto)
            . "&cat=" . urlencode($categoria);

        $dataView = [];
        $dataView["libros"] = $libros;
        $dataView["categorias"] = $categorias;
        $dataView["q"] = Html::e($texto);
        $dataView["cat"] = Html::e($categoria);
        $dataView["hayResultados"] = count($libros) > 0;
        $dataView["paginacion"] = Paging::getPagination(
            $total,
            CATALOGO_ITEMS_PER_PAGE,
            $pageNum,
            $urlBase,
            "Tienda-Catalogo"
        );

        Renderer::render(CATALOGO_VIEW, $dataView);
    }
}
