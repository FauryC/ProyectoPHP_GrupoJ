<?php

namespace Controllers\Mnt;

use Exception;
use Controllers\PrivateController;
use Views\Renderer;
use Dao\Mnt\Libros as LibroDAO;
use Dao\Security\Bitacora;
use Dao\Security\TipoEvento;
use Utilities\Csrf;
use Utilities\Html;
use Utilities\Site;
use Utilities\Validators;

const LIBRO_FORM_REDIRECT_URI = "index.php?page=Mnt-LibroList";
const LIBRO_FORM_VIEW_TEMPLATE = "mnt/libro_form";
const LIBRO_FORM_XSS_TOKEN = "libro_form";

class LibroForm extends PrivateController
{
    private string $mode = "NAS";
    private array $modes = [
        "INS" => "Creando Nuevo Libro",
        "UPD" => "Editar Libro - %s",
        "DEL" => "Eliminar Libro - %s",
        "DSP" => "Libro - %s"
    ];
    private array $libro = [
        "productId" => null,
        "productName" => "",
        "productAuthor" => "",
        "productISBN" => "",
        "productPublisher" => "",
        "productCategory" => "",
        "productDescription" => "",
        "productPrice" => "",
        "productImgUrl" => "",
        "productStock" => "",
    ];
    private $errors = [];

    public function run(): void
    {
        try {
            $this->getQueryParams();
            if ($this->isPostBack()) {
                $validado = $this->validarPostData();
                if ($validado) {
                    $this->procesarPost();
                }
            }
            $this->mostrarVista();
        } catch (Exception $ex) {
            error_log($ex->getMessage());
            Site::redirectToWithMsg(
                LIBRO_FORM_REDIRECT_URI,
                "Algo inesperado ocurrió, vuelva a intentar. Si el error persiste contacte al administrador."
            );
        }
    }

    private function getQueryParams(): void
    {
        $this->mode = $_GET["mode"] ?? "NAS";
        if (!isset($this->modes[$this->mode])) {
            throw new Exception("Modo no adecuado");
        }
        if ($this->mode !== "INS") {
            $this->libro["productId"] = intval($_GET["id"] ?? 0);
            if ($this->libro["productId"] == 0) {
                throw new Exception("ID es inválido.");
            }
            $libroFromDb = LibroDAO::getById($this->libro["productId"]);
            if (!$libroFromDb) {
                throw new Exception("Libro no encontrado");
            }
            foreach ($this->libro as $key => $_) {
                if (isset($libroFromDb[$key])) {
                    $this->libro[$key] = $libroFromDb[$key];
                }
            }
        }
    }

    private function validarPostData(): bool
    {
        $tmpMode = $_POST["mode"] ?? "NAP";
        if (!isset($this->modes[$tmpMode])) {
            throw new Exception("Error modo no es válido");
        }

        $tokenRecibido = $_POST["xssToken"] ?? "";
        if (!Csrf::validar(LIBRO_FORM_XSS_TOKEN, $tokenRecibido)) {
            $this->addViewError("La sesión del formulario expiró, por favor intenta de nuevo.");
            return false;
        }

        // En modo DEL solo se valida el token, no los campos.
        if ($this->mode === "DEL") {
            return true;
        }

        $titulo = trim($_POST["productName"] ?? "");
        $autor = trim($_POST["productAuthor"] ?? "");
        $isbn = trim($_POST["productISBN"] ?? "");
        $editorial = trim($_POST["productPublisher"] ?? "");
        $categoria = trim($_POST["productCategory"] ?? "");
        $descripcion = trim($_POST["productDescription"] ?? "");
        $precio = floatval($_POST["productPrice"] ?? 0);
        $imgUrl = trim($_POST["productImgUrl"] ?? "");
        $stock = intval($_POST["productStock"] ?? 0);

        if (Validators::IsEmpty($titulo)) {
            $this->addViewError("El título es requerido", "productName");
        }
        if (strlen($titulo) > 255) {
            $this->addViewError("El título no debe superar 255 caracteres", "productName");
        }
        if (Validators::IsEmpty($autor)) {
            $this->addViewError("El autor es requerido", "productAuthor");
        }
        if (!preg_match("/^[0-9\-]{10,20}$/", $isbn)) {
            $this->addViewError("El ISBN debe tener entre 10 y 20 dígitos (puede incluir guiones)", "productISBN");
        } elseif (LibroDAO::existeIsbn($isbn, intval($this->libro["productId"] ?? 0))) {
            $this->addViewError("Ya existe un libro registrado con ese ISBN", "productISBN");
        }
        if (Validators::IsEmpty($categoria)) {
            $this->addViewError("La categoría es requerida", "productCategory");
        }
        if ($precio <= 0) {
            $this->addViewError("El precio debe ser mayor a 0", "productPrice");
        }
        if ($stock < 0) {
            $this->addViewError("El stock no puede ser negativo", "productStock");
        }

        $this->libro["productName"] = $titulo;
        $this->libro["productAuthor"] = $autor;
        $this->libro["productISBN"] = $isbn;
        $this->libro["productPublisher"] = $editorial;
        $this->libro["productCategory"] = $categoria;
        $this->libro["productDescription"] = $descripcion;
        $this->libro["productPrice"] = $precio;
        $this->libro["productImgUrl"] = $imgUrl;
        $this->libro["productStock"] = $stock;

        return count($this->errors) <= 0;
    }

    private function procesarPost(): void
    {
        $usercod = \Utilities\Security::getUserId();

        switch ($this->mode) {
            case "INS":
                $nuevoId = LibroDAO::create(
                    $this->libro["productName"],
                    $this->libro["productAuthor"],
                    $this->libro["productISBN"],
                    $this->libro["productPublisher"],
                    $this->libro["productCategory"],
                    $this->libro["productDescription"],
                    $this->libro["productPrice"],
                    $this->libro["productImgUrl"],
                    $this->libro["productStock"]
                );
                if ($nuevoId > 0) {
                    Bitacora::registrar(
                        $usercod,
                        self::class,
                        "Libro creado: {$this->libro['productName']} (productId=$nuevoId)",
                        TipoEvento::NEGOCIO
                    );
                    Site::redirectToWithMsg(LIBRO_FORM_REDIRECT_URI, "¡Libro creado satisfactoriamente!");
                } else {
                    $this->addViewError("No se pudo insertar el nuevo libro");
                }
                break;

            case "UPD":
                $ok = LibroDAO::update(
                    intval($this->libro["productId"]),
                    $this->libro["productName"],
                    $this->libro["productAuthor"],
                    $this->libro["productISBN"],
                    $this->libro["productPublisher"],
                    $this->libro["productCategory"],
                    $this->libro["productDescription"],
                    $this->libro["productPrice"],
                    $this->libro["productImgUrl"],
                    $this->libro["productStock"]
                );
                if ($ok) {
                    Bitacora::registrar(
                        $usercod,
                        self::class,
                        "Libro actualizado (productId={$this->libro['productId']})",
                        TipoEvento::NEGOCIO
                    );
                    Site::redirectToWithMsg(LIBRO_FORM_REDIRECT_URI, "¡Libro actualizado satisfactoriamente!");
                } else {
                    $this->addViewError("No se pudo actualizar el libro");
                }
                break;

            case "DEL":
                $ok = LibroDAO::delete(intval($this->libro["productId"]));
                if ($ok) {
                    Bitacora::registrar(
                        $usercod,
                        self::class,
                        "Libro inactivado (productId={$this->libro['productId']})",
                        TipoEvento::NEGOCIO
                    );
                    Site::redirectToWithMsg(LIBRO_FORM_REDIRECT_URI, "¡Libro eliminado satisfactoriamente!");
                } else {
                    $this->addViewError("No se pudo eliminar el libro");
                }
                break;
        }
    }

    private function mostrarVista(): void
    {
        $dataView = [];
        $dataView["mode"] = $this->mode;
        $dataView["modeDsc"] = ($this->mode === "INS")
            ? $this->modes[$this->mode]
            : sprintf($this->modes[$this->mode], Html::e((string)$this->libro["productName"]));

        // Escapar todo lo que se refleja en el formulario (XSS).
        $libroEscapado = $this->libro;
        $libroEscapado["productId"] = (string)($libroEscapado["productId"] ?? "");
        foreach (["productName", "productAuthor", "productISBN", "productPublisher", "productCategory", "productDescription", "productImgUrl"] as $campo) {
            $libroEscapado[$campo] = Html::e((string)$libroEscapado[$campo]);
        }
        $dataView["libro"] = $libroEscapado;

        if (count($this->errors)) {
            foreach ($this->errors as $scope => $errs) {
                $dataView["error_" . $scope] = $errs;
            }
        }

        if (in_array($this->mode, ["DSP", "DEL"])) {
            $dataView["readonly"] = "readonly";
        }
        $dataView["editable"] = ($this->mode !== "DSP");
        $dataView["xssToken"] = Csrf::generar(LIBRO_FORM_XSS_TOKEN);

        Renderer::render(LIBRO_FORM_VIEW_TEMPLATE, $dataView);
    }

    private function addViewError($errorMsg, $context = "global"): void
    {
        if (isset($this->errors[$context])) {
            $this->errors[$context][] = $errorMsg;
        } else {
            $this->errors[$context] = [$errorMsg];
        }
    }
}
