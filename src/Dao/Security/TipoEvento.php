<?php

namespace Dao\Security;

final class TipoEvento extends \Utilities\Enum
{
    const INFO       = "INF"; // evento informativo (login ok, logout, etc.)
    const SEGURIDAD  = "SEC"; // evento de seguridad (login fallido, csrf, no autorizado)
    const NEGOCIO    = "NEG"; // evento de negocio (crear libro, transacción, etc.)
    const ERROR      = "ERR"; // error inesperado
}
