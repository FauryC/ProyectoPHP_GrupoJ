<?php

namespace Dao\Pagos;

use Dao\Table;

/*
Tabla `transacciones`:
    trxcod              int AI PK
    usercod             bigint FK -> usuario
    trxfecha            datetime
    trxtotal            decimal(12,2)
    trxestado           varchar(20)  -- PENDIENTE | COMPLETADA | FALLIDA
    trxpaypalorderid    varchar(64)
    trxmetodopago       varchar(20)

Tabla `transaccion_detalle`:
    dettrxcod   int AI PK
    trxcod      int FK -> transacciones
    productId   int FK -> products
    detctd      int      -- cantidad
    detprc      decimal(10,2)  -- precio unitario al momento de la compra
    detsub      decimal(12,2)  -- subtotal (detctd * detprc)
*/

class Transacciones extends Table
{
    const PENDIENTE = "PENDIENTE";
    const COMPLETADA = "COMPLETADA";
    const FALLIDA = "FALLIDA";

    public static function crear($usercod, $total, $paypalOrderId, $metodoPago = "PAYPAL"): int
    {
        $sqlIns = "INSERT INTO transacciones
            (usercod, trxfecha, trxtotal, trxestado, trxpaypalorderid, trxmetodopago)
            VALUES (:usercod, NOW(), :total, :estado, :orderid, :metodo);";

        return self::executeInsertAndGetId($sqlIns, array(
            "usercod" => intval($usercod),
            "total" => $total,
            "estado" => self::PENDIENTE,
            "orderid" => (string)$paypalOrderId,
            "metodo" => $metodoPago,
        ));
    }

    public static function agregarDetalle($trxcod, $productId, $cantidad, $precioUnitario): bool
    {
        $subtotal = round(floatval($precioUnitario) * intval($cantidad), 2);

        $sqlIns = "INSERT INTO transaccion_detalle (trxcod, productId, detctd, detprc, detsub)
            VALUES (:trxcod, :productId, :cantidad, :precio, :subtotal);";

        return self::executeNonQuery($sqlIns, array(
            "trxcod" => intval($trxcod),
            "productId" => intval($productId),
            "cantidad" => intval($cantidad),
            "precio" => $precioUnitario,
            "subtotal" => $subtotal,
        ));
    }

    public static function actualizarEstado($trxcod, $estado): bool
    {
        $sqlUpd = "UPDATE transacciones SET trxestado = :estado WHERE trxcod = :trxcod;";
        return self::executeNonQuery($sqlUpd, array(
            "estado" => $estado,
            "trxcod" => intval($trxcod),
        ));
    }

    public static function getById($trxcod)
    {
        $sqlstr = "SELECT * FROM transacciones WHERE trxcod = :trxcod;";
        return self::obtenerUnRegistro($sqlstr, array("trxcod" => intval($trxcod)));
    }

    public static function getByPaypalOrderId($paypalOrderId)
    {
        $sqlstr = "SELECT * FROM transacciones WHERE trxpaypalorderid = :orderid
            ORDER BY trxcod DESC LIMIT 1;";
        return self::obtenerUnRegistro($sqlstr, array("orderid" => (string)$paypalOrderId));
    }

    // Histórico del usuario logueado. NUNCA debe recibir el usercod
    // desde un parámetro externo (GET/POST) para evitar que un
    // usuario vea el histórico de otro; siempre debe venir de
    // Utilities\Security::getUserId() en el controlador.
    public static function getHistorialByUsuario($usercod): array
    {
        $sqlstr = "SELECT * FROM transacciones WHERE usercod = :usercod
            ORDER BY trxfecha DESC;";
        return self::obtenerRegistros($sqlstr, array("usercod" => intval($usercod)));
    }

    public static function getDetalleByTransaccion($trxcod): array
    {
        $sqlstr = "SELECT d.*, p.productName, p.productAuthor
            FROM transaccion_detalle d INNER JOIN products p ON p.productId = d.productId
            WHERE d.trxcod = :trxcod;";
        return self::obtenerRegistros($sqlstr, array("trxcod" => intval($trxcod)));
    }

    // Verifica que la transacción pertenezca al usuario dado, para
    // que el controlador de histórico pueda rechazar el detalle de
    // una transacción ajena aunque alguien intente adivinar el id.
    public static function perteneceAUsuario($trxcod, $usercod): bool
    {
        $row = self::getById($trxcod);
        return $row && intval($row["usercod"]) === intval($usercod);
    }
}
