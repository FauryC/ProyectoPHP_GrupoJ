<?php

namespace Dao\Security;

/*
bitacoracod     int AI PK
bitacorafch     datetime
bitprograma     varchar(255)   -- controlador/módulo que originó el evento
bitdescripcion  varchar(255)   -- descripción corta del evento
bitobservacion  mediumtext     -- detalle adicional (opcional)
bitTipo         char(3)        -- tipo de evento (ver TipoEvento)
bitusuario      bigint         -- usercod (0 si es anónimo / no autenticado)
*/

class Bitacora extends \Dao\Table
{
    // Registra un evento de auditoría. Nunca debe interrumpir el
    // flujo de la aplicación: si falla el registro, solo se deja
    // constancia en el log de errores de PHP.
    public static function registrar(
        $usercod,
        $programa,
        $descripcion,
        $tipo = TipoEvento::INFO,
        $observacion = ""
    ) {
        try {
            $sqlIns = "INSERT INTO `bitacora`
                (`bitacorafch`, `bitprograma`, `bitdescripcion`, `bitobservacion`, `bitTipo`, `bitusuario`)
                VALUES
                (NOW(), :bitprograma, :bitdescripcion, :bitobservacion, :bitTipo, :bitusuario);";

            return self::executeNonQuery(
                $sqlIns,
                array(
                    "bitprograma" => $programa,
                    "bitdescripcion" => $descripcion,
                    "bitobservacion" => $observacion,
                    "bitTipo" => $tipo,
                    "bitusuario" => intval($usercod)
                )
            );
        } catch (\Exception $ex) {
            error_log("No se pudo registrar bitácora: " . $ex->getMessage());
            return false;
        }
    }

    public static function getByUsuario($usercod, $limit = 50)
    {
        $sqlstr = "SELECT * FROM bitacora WHERE bitusuario = :usercod
            ORDER BY bitacorafch DESC LIMIT :limit;";
        return self::obtenerRegistros(
            $sqlstr,
            array("usercod" => intval($usercod), "limit" => intval($limit))
        );
    }

    public static function getRecientes($limit = 100)
    {
        $sqlstr = "SELECT * FROM bitacora ORDER BY bitacorafch DESC LIMIT :limit;";
        return self::obtenerRegistros($sqlstr, array("limit" => intval($limit)));
    }
}
