<?php

namespace Controllers\Sec;

use Controllers\PublicController;
use Dao\Security\Security as SecurityDao;
use Dao\Security\TipoEvento;
use Utilities\Csrf;
use Utilities\Site;
use Utilities\Validators;
use Exception;

const REGISTER_XSS_FORM = "sec_register";

class Register extends PublicController
{
    private $txtEmail = "";
    private $txtPswd = "";
    private $errorEmail = "";
    private $errorPswd = "";
    private $generalError = "";
    private $hasErrors = false;

    public function run(): void
    {
        if ($this->isPostBack()) {
            $this->procesarPost();
        }

        $viewData = get_object_vars($this);
        $viewData["txtEmail"] = \Utilities\Html::e($this->txtEmail);
        $viewData["xssToken"] = Csrf::generar(REGISTER_XSS_FORM);
        \Views\Renderer::render("security/sigin", $viewData);
    }

    private function procesarPost(): void
    {
        $tokenRecibido = $_POST["xssToken"] ?? "";
        if (!Csrf::validar(REGISTER_XSS_FORM, $tokenRecibido)) {
            $this->generalError = "La sesión del formulario expiró, por favor intenta de nuevo.";
            $this->hasErrors = true;
            return;
        }

        $this->txtEmail = trim($_POST["txtEmail"] ?? "");
        $this->txtPswd = $_POST["txtPswd"] ?? "";

        if (!Validators::IsValidEmail($this->txtEmail)) {
            $this->errorEmail = "El correo no tiene el formato adecuado";
            $this->hasErrors = true;
        }
        if (!Validators::IsValidPassword($this->txtPswd)) {
            $this->errorPswd = "La contraseña debe tener al menos 8 caracteres, una mayúscula, un número y un caracter especial.";
            $this->hasErrors = true;
        }

        if ($this->hasErrors) {
            return;
        }

        try {
            $nuevoId = SecurityDao::newUsuario($this->txtEmail, $this->txtPswd);
            if ($nuevoId) {
                $usuario = SecurityDao::getUsuarioByEmail($this->txtEmail);
                // Todo usuario que se registra por la tienda pública
                // recibe automáticamente el rol de negocio CLIENTE.
                SecurityDao::asignarRol($usuario["usercod"], "CLIENTE");

                \Dao\Security\Bitacora::registrar(
                    $usuario["usercod"],
                    self::class,
                    "Registro de nuevo usuario",
                    TipoEvento::INFO
                );

                Site::redirectToWithMsg(
                    "index.php?page=sec_login",
                    "¡Usuario Registrado Satisfactoriamente!"
                );
            } else {
                $this->generalError = "No se pudo completar el registro, intenta nuevamente.";
                $this->hasErrors = true;
            }
        } catch (Exception $ex) {
            error_log($ex->getMessage());
            $this->generalError = $ex->getMessage();
            $this->hasErrors = true;
        }
    }
}
