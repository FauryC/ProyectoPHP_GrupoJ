<?php

namespace Utilities;

class Site
{
    public static function configure()
    {
        $donenv = new \Utilities\DotEnv("parameters.env");
        \Utilities\Context::setArrayToContext($donenv->load());
        date_default_timezone_set(\Utilities\Context::getContextByKey("TIMEZONE"));
        \Utilities\Context::setContext('CURRENT_YEAR', date("Y"));
        self::configureBaseDir();
    }

    // BASE_DIR se auto-detecta a partir de la carpeta real desde la
    // que se está sirviendo index.php (dirname de SCRIPT_NAME), en
    // vez de depender de que alguien lo escriba a mano en
    // parameters.env. Esto evita el problema de que, si BASE_DIR
    // queda mal configurado (vacío, sin "/" inicial, con el nombre
    // de carpeta equivocado, etc.), todas las URLs generadas por la
    // app -assets (css/js/imgs), links internos, y en particular el
    // return_url/cancel_url que se le manda a PayPal- queden rotas.
    // Así funciona sin importar cómo se llame la carpeta del
    // proyecto (o si vive en la raíz del dominio), y sin importar
    // qué tenga escrito parameters.env, lo cual además evita que
    // este problema le pase a cualquier otra persona del equipo que
    // clone el proyecto en una carpeta con otro nombre.
    private static function configureBaseDir()
    {
        if (!isset($_SERVER["SCRIPT_NAME"])) {
            // No hay una petición HTTP real detrás (p.ej. un script
            // de CLI). En ese caso se respeta lo que haya cargado
            // parameters.env, si acaso algo.
            return;
        }
        $scriptDir = str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"]));
        $baseDir = rtrim($scriptDir, "/");
        if ($baseDir === ".") {
            $baseDir = "";
        }
        \Utilities\Context::setContext("BASE_DIR", $baseDir);
    }
    public static function getPageRequest()
    {
        $pageRequest = Context::getContextByKey("PUBLIC_DEFAULT_CONTROLLER");
        if (\Utilities\Security::isLogged()) {
            $pageRequest = Context::getContextByKey("PRIVATE_DEFAULT_CONTROLLER");
        }
        if (isset($_GET["page"])) {
            $pageRequest = str_replace(array("_", "-", "."), "\\", $_GET["page"]);
        }
        Context::setArrayToContext($_GET);
        Context::setContext("request_uri", $_SERVER["REQUEST_URI"]);
        return "Controllers\\" . $pageRequest;
        //  \\Controllers\\rpts\\reportusers 
    }
    public static function redirectTo($url)
    {
        if (Context::getContextByKey("USE_URLREWRITE") == "1") {
            header("Location:" . \Views\Renderer::rewriteUrl($url));
        } else {
            header("Location:" . $url);
        }

        die();
    }
    public static function redirectToWithMsg($url, $msg)
    {
        echo '<script>alert("' . $msg . '");';
        echo ' window.location.assign("' . $url . '");</script>';
        die();
    }
    public static function addLink($href)
    {
        $tmpLinks = \Utilities\Context::getContextByKey("SiteLinks");
        if ($tmpLinks === "") {
            $tmpLinks = array($href);
        } else {
            $tmpLinks[] = $href;
        }
        \Utilities\Context::setContext("SiteLinks", $tmpLinks);
    }
    public static function addBeginScript($src)
    {
        $tmpSrcs = \Utilities\Context::getContextByKey("BeginScripts");
        if ($tmpSrcs === "") {
            $tmpSrcs = array($src);
        } else {
            $tmpSrcs[] = $src;
        }
        \Utilities\Context::setContext("BeginScripts", $tmpSrcs);
    }
    public static function addEndScript($src)
    {
        $tmpSrcs = \Utilities\Context::getContextByKey("EndScripts");
        if ($tmpSrcs === "") {
            $tmpSrcs = array($src);
        } else {
            $tmpSrcs[] = $src;
        }
        \Utilities\Context::setContext("EndScripts", $tmpSrcs);
    }
    public static function logError($ex, $errorCode)
    {
        error_log($ex);
        \Utilities\Context::setContext("ERROR_CODE", $errorCode);
        \Utilities\Context::setContext("ERROR_MSG", $ex);
    }
}
