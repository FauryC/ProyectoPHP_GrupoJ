<?php
namespace Controllers\Sec;

use Dao\Security\Security as SecurityDao;
use Dao\Security\Estados;
use Dao\Security\Bitacora;
use Dao\Security\TipoEvento;
use Utilities\Csrf;

const LOGIN_XSS_FORM = "sec_login";

class Login extends \Controllers\PublicController
{
    private $txtEmail = "";
    private $txtPswd = "";
    private $errorEmail = "";
    private $errorPswd = "";
    private $generalError = "";
    private $hasError = false;

    public function run() :void
    {
        if ($this->isPostBack()) {
            $this->procesarPost();
        }
        $dataView = get_object_vars($this);
        $dataView["txtEmail"] = \Utilities\Html::e($this->txtEmail);
        $dataView["xssToken"] = Csrf::generar(LOGIN_XSS_FORM);
        \Views\Renderer::render("security/login", $dataView);
    }

    private function procesarPost(): void
    {
        $tokenRecibido = $_POST["xssToken"] ?? "";
        if (!Csrf::validar(LOGIN_XSS_FORM, $tokenRecibido)) {
            $this->generalError = "La sesión del formulario expiró, por favor intenta de nuevo.";
            $this->hasError = true;
            return;
        }

        $this->txtEmail = trim($_POST["txtEmail"] ?? "");
        $this->txtPswd = $_POST["txtPswd"] ?? "";

        if (!\Utilities\Validators::IsValidEmail($this->txtEmail)) {
            $this->errorEmail = "¡Correo no tiene el formato adecuado!";
            $this->hasError = true;
        }
        if (\Utilities\Validators::IsEmpty($this->txtPswd)) {
            $this->errorPswd = "¡Debe ingresar una contraseña!";
            $this->hasError = true;
        }
        if ($this->hasError) {
            return;
        }

        $dbUser = SecurityDao::getUsuarioByEmail($this->txtEmail);
        if (!$dbUser) {
            Bitacora::registrar(
                0,
                self::class,
                "Intento de login con correo no registrado",
                TipoEvento::SEGURIDAD,
                $this->txtEmail
            );
            $this->generalError = "¡Credenciales son incorrectas!";
            $this->hasError = true;
            return;
        }

        if ($dbUser["userest"] != Estados::ACTIVO) {
            Bitacora::registrar(
                $dbUser["usercod"],
                self::class,
                "Intento de login con cuenta en estado " . $dbUser["userest"],
                TipoEvento::SEGURIDAD
            );
            $this->generalError = "¡Credenciales son incorrectas!";
            $this->hasError = true;
            return;
        }

        if (!SecurityDao::verifyPassword($this->txtPswd, $dbUser["userpswd"])) {
            Bitacora::registrar(
                $dbUser["usercod"],
                self::class,
                "Contraseña incorrecta",
                TipoEvento::SEGURIDAD
            );
            $this->generalError = "¡Credenciales son incorrectas!";
            $this->hasError = true;
            return;
        }

        // Login correcto: se regenera el ID de sesión para prevenir
        // fijación de sesión (session fixation).
        session_regenerate_id(true);

        \Utilities\Security::login(
            $dbUser["usercod"],
            $dbUser["username"],
            $dbUser["useremail"]
        );

        // Todo lo que el visitante haya agregado al carrito antes de
        // loguearse se traslada a su carrito de usuario.
        $anoncod = \Utilities\Cart\CartFns::getAnonCartId();
        \Dao\Cart\Cart::mergeAnonToUsuario($anoncod, $dbUser["usercod"]);

        Bitacora::registrar(
            $dbUser["usercod"],
            self::class,
            "Inicio de sesión exitoso",
            TipoEvento::INFO
        );

        $redirTo = \Utilities\Context::getContextByKey("redirto");
        if ($redirTo !== "") {
            \Utilities\Site::redirectTo($redirTo);
        } else {
            \Utilities\Site::redirectTo("index.php");
        }
    }
}
