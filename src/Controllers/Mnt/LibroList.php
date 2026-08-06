<?php

namespace Controllers\Mnt;

use Controllers\PrivateController;
use Views\Renderer;
use Dao\Mnt\Libros as LibroDAO;
use Dao\Security\Bitacora;
use Dao\Security\TipoEvento;
use Utilities\Csrf;
use Utilities\Html;
use Utilities\Site;

const LIBRO_LIST_VIEW = "mnt/libro_lista";
const LIBRO_LIST_XSS_TOKEN = "libro_list";
const LIBRO_LIST_VIEW_URI = "index.php?page=Mnt-LibroList";

class LibroList extends PrivateController
{
    public function run(): void
    {
        if ($this->isPostBack()) {
            $this->procesarAccionRapida();
        }

        $registros = LibroDAO::getAll();

        $libros = [];
        foreach ($registros as $row) {
            $row["productName"] = Html::e($row["productName"]);
            $row["productAuthor"] = Html::e($row["productAuthor"]);
            $row["productISBN"] = Html::e($row["productISBN"]);
            $row["productCategory"] = Html::e($row["productCategory"]);
            $row["estadoDsc"] = $row["productStatus"] === "ACT" ? "Activo" : "Inactivo";
            $libros[] = $row;
        }

        $dataView = [];
        $dataView["libros"] = $libros;
        $dataView["xssToken"] = Csrf::generar(LIBRO_LIST_XSS_TOKEN);

        Renderer::render(LIBRO_LIST_VIEW, $dataView);
    }

    // Activar / Inactivar directo desde la lista (sin pasar por el form).
    private function procesarAccionRapida(): void
    {
        $tokenRecibido = $_POST["xssToken"] ?? "";
        if (!Csrf::validar(LIBRO_LIST_XSS_TOKEN, $tokenRecibido)) {
            return;
        }

        $productId = intval($_POST["productId"] ?? 0);
        $accion = $_POST["accion"] ?? "";
        if ($productId <= 0) {
            return;
        }

        if ($accion === "INA") {
            LibroDAO::delete($productId);
            Bitacora::registrar(
                \Utilities\Security::getUserId(),
                self::class,
                "Libro inactivado (productId=$productId)",
                TipoEvento::NEGOCIO
            );
        } elseif ($accion === "ACT") {
            LibroDAO::reactivar($productId);
            Bitacora::registrar(
                \Utilities\Security::getUserId(),
                self::class,
                "Libro reactivado (productId=$productId)",
                TipoEvento::NEGOCIO
            );
        }

        Site::redirectTo(LIBRO_LIST_VIEW_URI);
    }
}
