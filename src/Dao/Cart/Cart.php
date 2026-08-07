<?php

namespace Dao\Cart;

class Cart extends \Dao\Table
{
    public static function getProductosDisponibles()
    {
        $sqlAllProductosActivos = "SELECT * from products where productStatus in ('ACT');";
        $productosDisponibles = self::obtenerRegistros($sqlAllProductosActivos, array());

        //Sacar el stock de productos con carretilla autorizada
        $deltaAutorizada = \Utilities\Cart\CartFns::getAuthTimeDelta();
        $sqlCarretillaAutorizada = "select productId, sum(crrctd) as reserved
            from carretilla where TIME_TO_SEC(TIMEDIFF(now(), crrfching)) <= :delta
            group by productId;";
        $prodsCarretillaAutorizada = self::obtenerRegistros(
            $sqlCarretillaAutorizada,
            array("delta" => $deltaAutorizada)
        );
        //Sacar el stock de productos con carretilla no autorizada
        $deltaNAutorizada = \Utilities\Cart\CartFns::getUnAuthTimeDelta();
        $sqlCarretillaNAutorizada = "select productId, sum(crrctd) as reserved
            from carretillaanon where TIME_TO_SEC(TIMEDIFF(now(), crrfching)) <= :delta
            group by productId;";
        $prodsCarretillaNAutorizada = self::obtenerRegistros(
            $sqlCarretillaNAutorizada,
            array("delta" => $deltaNAutorizada)
        );
        $productosCurados = array();
        foreach ($productosDisponibles as $producto) {
            if (!isset($productosCurados[$producto["productId"]])) {
                $productosCurados[$producto["productId"]] = $producto;
            }
        }
        foreach ($prodsCarretillaAutorizada as $producto) {
            if (isset($productosCurados[$producto["productId"]])) {
                $productosCurados[$producto["productId"]]["productStock"] -= $producto["reserved"];
            }
        }
        foreach ($prodsCarretillaNAutorizada as $producto) {
            if (isset($productosCurados[$producto["productId"]])) {
                $productosCurados[$producto["productId"]]["productStock"] -= $producto["reserved"];
            }
        }
        $productosDisponibles = null;
        $prodsCarretillaAutorizada = null;
        $prodsCarretillaNAutorizada = null;
        return $productosCurados;
    }

    public static function getProductoDisponible($productId)
    {
        $sqlAllProductosActivos = "SELECT * from products where productStatus in ('ACT') and productId=:productId;";
        $productosDisponibles = self::obtenerRegistros($sqlAllProductosActivos, array("productId" => $productId));

        //Sacar el stock de productos con carretilla autorizada
        $deltaAutorizada = \Utilities\Cart\CartFns::getAuthTimeDelta();
        $sqlCarretillaAutorizada = "select productId, sum(crrctd) as reserved
            from carretilla where productId=:productId and TIME_TO_SEC(TIMEDIFF(now(), crrfching)) <= :delta
            group by productId;";
        $prodsCarretillaAutorizada = self::obtenerRegistros(
            $sqlCarretillaAutorizada,
            array("productId" => $productId, "delta" => $deltaAutorizada)
        );
        //Sacar el stock de productos con carretilla no autorizada
        $deltaNAutorizada = \Utilities\Cart\CartFns::getUnAuthTimeDelta();
        $sqlCarretillaNAutorizada = "select productId, sum(crrctd) as reserved
            from carretillaanon where productId = :productId and TIME_TO_SEC(TIMEDIFF(now(), crrfching)) <= :delta
            group by productId;";
        $prodsCarretillaNAutorizada = self::obtenerRegistros(
            $sqlCarretillaNAutorizada,
            array("productId" => $productId, "delta" => $deltaNAutorizada)
        );
        $productosCurados = array();
        foreach ($productosDisponibles as $producto) {
            if (!isset($productosCurados[$producto["productId"]])) {
                $productosCurados[$producto["productId"]] = $producto;
            }
        }
        foreach ($prodsCarretillaAutorizada as $producto) {
            if (isset($productosCurados[$producto["productId"]])) {
                $productosCurados[$producto["productId"]]["productStock"] -= $producto["reserved"];
            }
        }
        foreach ($prodsCarretillaNAutorizada as $producto) {
            if (isset($productosCurados[$producto["productId"]])) {
                $productosCurados[$producto["productId"]]["productStock"] -= $producto["reserved"];
            }
        }
        $productosDisponibles = null;
        $prodsCarretillaAutorizada = null;
        $prodsCarretillaNAutorizada = null;
        return $productosCurados;
    }

    public static function getProducto($productId)
    {
        $sqlAllProductosActivos = "SELECT * from products where productId=:productId;";
        $productosDisponibles = self::obtenerRegistros($sqlAllProductosActivos, array("productId" => $productId));
        return $productosDisponibles;
    }

    // ------------------------------------------------------------------
    // Stock disponible para UNA identidad concreta (usuario o anónimo).
    // A diferencia de getProductoDisponible(), esta resta únicamente lo
    // reservado por OTROS carritos, para no penalizar al propio usuario
    // cuando ya tiene ese producto en su carrito y solo quiere aumentar
    // la cantidad.
    // ------------------------------------------------------------------
    public static function getStockDisponibleParaIdentidad($productId, $usercod, $anoncod)
    {
        $producto = self::obtenerUnRegistro(
            "SELECT * FROM products WHERE productId=:productId AND productStatus='ACT';",
            array("productId" => $productId)
        );
        if (!$producto) {
            return 0;
        }

        $deltaAuth = \Utilities\Cart\CartFns::getAuthTimeDelta();
        $reservadoAuth = self::obtenerUnRegistro(
            "SELECT COALESCE(SUM(crrctd),0) as reservado FROM carretilla
                WHERE productId=:productId AND usercod <> :usercod
                AND TIME_TO_SEC(TIMEDIFF(now(), crrfching)) <= :delta;",
            array("productId" => $productId, "usercod" => intval($usercod), "delta" => $deltaAuth)
        );

        $deltaAnon = \Utilities\Cart\CartFns::getUnAuthTimeDelta();
        $reservadoAnon = self::obtenerUnRegistro(
            "SELECT COALESCE(SUM(crrctd),0) as reservado FROM carretillaanon
                WHERE productId=:productId AND anoncod <> :anoncod
                AND TIME_TO_SEC(TIMEDIFF(now(), crrfching)) <= :delta;",
            array("productId" => $productId, "anoncod" => (string)$anoncod, "delta" => $deltaAnon)
        );

        $reservado = intval($reservadoAuth["reservado"] ?? 0) + intval($reservadoAnon["reservado"] ?? 0);
        return max(0, intval($producto["productStock"]) - $reservado);
    }

    // ---------------------- Carrito de USUARIO logueado ----------------------

    public static function getItemsUsuario($usercod): array
    {
        $sqlstr = "SELECT c.usercod, c.productId, c.crrctd, c.crrprc, c.crrfching,
                p.productName, p.productAuthor, p.productImgUrl, p.productStock, p.productStatus
            FROM carretilla c INNER JOIN products p ON p.productId = c.productId
            WHERE c.usercod = :usercod
            ORDER BY c.crrfching DESC;";
        return self::obtenerRegistros($sqlstr, array("usercod" => intval($usercod)));
    }

    public static function agregarItemUsuario($usercod, $productId, $cantidad): bool
    {
        $producto = self::obtenerUnRegistro(
            "SELECT productPrice FROM products WHERE productId=:productId;",
            array("productId" => $productId)
        );
        if (!$producto) {
            return false;
        }

        $sql = "INSERT INTO carretilla (usercod, productId, crrctd, crrprc, crrfching)
            VALUES (:usercod, :productId, :cantidad, :precio, NOW())
            ON DUPLICATE KEY UPDATE
                crrctd = crrctd + VALUES(crrctd),
                crrprc = VALUES(crrprc),
                crrfching = NOW();";

        return self::executeNonQuery($sql, array(
            "usercod" => intval($usercod),
            "productId" => intval($productId),
            "cantidad" => intval($cantidad),
            "precio" => $producto["productPrice"],
        ));
    }

    public static function actualizarCantidadUsuario($usercod, $productId, $cantidad): bool
    {
        if ($cantidad <= 0) {
            return self::eliminarItemUsuario($usercod, $productId);
        }
        $sql = "UPDATE carretilla SET crrctd = :cantidad, crrfching = NOW()
            WHERE usercod = :usercod AND productId = :productId;";
        return self::executeNonQuery($sql, array(
            "cantidad" => intval($cantidad),
            "usercod" => intval($usercod),
            "productId" => intval($productId),
        ));
    }

    public static function eliminarItemUsuario($usercod, $productId): bool
    {
        $sql = "DELETE FROM carretilla WHERE usercod = :usercod AND productId = :productId;";
        return self::executeNonQuery($sql, array("usercod" => intval($usercod), "productId" => intval($productId)));
    }

    public static function vaciarCarritoUsuario($usercod): bool
    {
        $sql = "DELETE FROM carretilla WHERE usercod = :usercod;";
        return self::executeNonQuery($sql, array("usercod" => intval($usercod)));
    }

    // ---------------------- Carrito ANÓNIMO ----------------------

    public static function getItemsAnon($anoncod): array
    {
        $sqlstr = "SELECT c.anoncod, c.productId, c.crrctd, c.crrprc, c.crrfching,
                p.productName, p.productAuthor, p.productImgUrl, p.productStock, p.productStatus
            FROM carretillaanon c INNER JOIN products p ON p.productId = c.productId
            WHERE c.anoncod = :anoncod
            ORDER BY c.crrfching DESC;";
        return self::obtenerRegistros($sqlstr, array("anoncod" => (string)$anoncod));
    }

    public static function agregarItemAnon($anoncod, $productId, $cantidad): bool
    {
        $producto = self::obtenerUnRegistro(
            "SELECT productPrice FROM products WHERE productId=:productId;",
            array("productId" => $productId)
        );
        if (!$producto) {
            return false;
        }

        $sql = "INSERT INTO carretillaanon (anoncod, productId, crrctd, crrprc, crrfching)
            VALUES (:anoncod, :productId, :cantidad, :precio, NOW())
            ON DUPLICATE KEY UPDATE
                crrctd = crrctd + VALUES(crrctd),
                crrprc = VALUES(crrprc),
                crrfching = NOW();";

        return self::executeNonQuery($sql, array(
            "anoncod" => (string)$anoncod,
            "productId" => intval($productId),
            "cantidad" => intval($cantidad),
            "precio" => $producto["productPrice"],
        ));
    }

    public static function actualizarCantidadAnon($anoncod, $productId, $cantidad): bool
    {
        if ($cantidad <= 0) {
            return self::eliminarItemAnon($anoncod, $productId);
        }
        $sql = "UPDATE carretillaanon SET crrctd = :cantidad, crrfching = NOW()
            WHERE anoncod = :anoncod AND productId = :productId;";
        return self::executeNonQuery($sql, array(
            "cantidad" => intval($cantidad),
            "anoncod" => (string)$anoncod,
            "productId" => intval($productId),
        ));
    }

    public static function eliminarItemAnon($anoncod, $productId): bool
    {
        $sql = "DELETE FROM carretillaanon WHERE anoncod = :anoncod AND productId = :productId;";
        return self::executeNonQuery($sql, array("anoncod" => (string)$anoncod, "productId" => intval($productId)));
    }

    public static function vaciarCarritoAnon($anoncod): bool
    {
        $sql = "DELETE FROM carretillaanon WHERE anoncod = :anoncod;";
        return self::executeNonQuery($sql, array("anoncod" => (string)$anoncod));
    }

    // Al iniciar sesión, todo lo que el visitante armó como anónimo
    // se traslada a su carrito de usuario (sumando cantidades si el
    // producto ya estaba en ambos), y se limpia el carrito anónimo.
    public static function mergeAnonToUsuario($anoncod, $usercod): void
    {
        $itemsAnon = self::getItemsAnon($anoncod);
        foreach ($itemsAnon as $item) {
            self::agregarItemUsuario($usercod, $item["productId"], $item["crrctd"]);
        }
        self::vaciarCarritoAnon($anoncod);
    }
}
