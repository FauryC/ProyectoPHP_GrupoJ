<?php

namespace Dao\Mnt;

use Dao\Table;

/*
Tabla `products` (extendida en 03_libros.sql):
    productId          int AI PK
    productName         varchar(255)   -- título del libro
    productAuthor       varchar(150)
    productISBN         varchar(20)
    productPublisher    varchar(150)
    productCategory     varchar(50)
    productDescription  text
    productPrice        decimal(10,2)
    productImgUrl       varchar(255)
    productStock        int
    productStatus       char(3)        -- ACT / INA (soft delete)
*/

class Libros extends Table
{
    // Listado para el panel de administración (incluye inactivos).
    public static function getAll(): array
    {
        $sqlstr = "SELECT * FROM products ORDER BY productId DESC;";
        return self::obtenerRegistros($sqlstr, []);
    }

    public static function getById(int $productId)
    {
        $sqlstr = "SELECT * FROM products WHERE productId = :productId;";
        return self::obtenerUnRegistro($sqlstr, ["productId" => $productId]);
    }

    public static function getCategorias(): array
    {
        $sqlstr = "SELECT DISTINCT productCategory FROM products
            WHERE productStatus = 'ACT' AND productCategory <> ''
            ORDER BY productCategory ASC;";
        return self::obtenerRegistros($sqlstr, []);
    }

    // Catálogo público con búsqueda + filtro por categoría + paginación.
    public static function buscarActivos(
        string $texto = "",
        string $categoria = "",
        int $page = 1,
        int $itemsPerPage = 9
    ): array {
        $where = "WHERE productStatus = 'ACT'";
        $params = [];

        if (trim($texto) !== "") {
            $where .= " AND (productName LIKE :texto OR productAuthor LIKE :texto)";
            $params["texto"] = "%" . trim($texto) . "%";
        }
        if (trim($categoria) !== "") {
            $where .= " AND productCategory = :categoria";
            $params["categoria"] = trim($categoria);
        }

        $offset = max(0, ($page - 1)) * $itemsPerPage;

        $sqlstr = "SELECT * FROM products $where
            ORDER BY productName ASC
            LIMIT :limit OFFSET :offset;";
        $params["limit"] = $itemsPerPage;
        $params["offset"] = $offset;

        return self::obtenerRegistros($sqlstr, $params);
    }

    public static function contarActivos(string $texto = "", string $categoria = ""): int
    {
        $where = "WHERE productStatus = 'ACT'";
        $params = [];

        if (trim($texto) !== "") {
            $where .= " AND (productName LIKE :texto OR productAuthor LIKE :texto)";
            $params["texto"] = "%" . trim($texto) . "%";
        }
        if (trim($categoria) !== "") {
            $where .= " AND productCategory = :categoria";
            $params["categoria"] = trim($categoria);
        }

        $sqlstr = "SELECT COUNT(*) as total FROM products $where;";
        $row = self::obtenerUnRegistro($sqlstr, $params);
        return $row ? intval($row["total"]) : 0;
    }

    public static function create(
        string $titulo,
        string $autor,
        string $isbn,
        string $editorial,
        string $categoria,
        string $descripcion,
        float $precio,
        string $imgUrl,
        int $stock
    ): int {
        $sqlIns = "INSERT INTO products
            (productName, productAuthor, productISBN, productPublisher, productCategory,
             productDescription, productPrice, productImgUrl, productStock, productStatus)
            VALUES
            (:productName, :productAuthor, :productISBN, :productPublisher, :productCategory,
             :productDescription, :productPrice, :productImgUrl, :productStock, 'ACT');";

        $params = [
            "productName" => $titulo,
            "productAuthor" => $autor,
            "productISBN" => $isbn,
            "productPublisher" => $editorial,
            "productCategory" => $categoria,
            "productDescription" => $descripcion,
            "productPrice" => $precio,
            "productImgUrl" => $imgUrl,
            "productStock" => $stock,
        ];

        return self::executeInsertAndGetId($sqlIns, $params);
    }

    public static function update(
        int $productId,
        string $titulo,
        string $autor,
        string $isbn,
        string $editorial,
        string $categoria,
        string $descripcion,
        float $precio,
        string $imgUrl,
        int $stock
    ): bool {
        $sqlUpd = "UPDATE products SET
            productName = :productName,
            productAuthor = :productAuthor,
            productISBN = :productISBN,
            productPublisher = :productPublisher,
            productCategory = :productCategory,
            productDescription = :productDescription,
            productPrice = :productPrice,
            productImgUrl = :productImgUrl,
            productStock = :productStock
            WHERE productId = :productId;";

        $params = [
            "productName" => $titulo,
            "productAuthor" => $autor,
            "productISBN" => $isbn,
            "productPublisher" => $editorial,
            "productCategory" => $categoria,
            "productDescription" => $descripcion,
            "productPrice" => $precio,
            "productImgUrl" => $imgUrl,
            "productStock" => $stock,
            "productId" => $productId,
        ];

        return self::executeNonQuery($sqlUpd, $params);
    }

    // Soft delete: el libro deja de mostrarse en el catálogo público
    // pero se conserva para no romper el histórico de transacciones
    // que ya lo hayan referenciado.
    public static function delete(int $productId): bool
    {
        $sqlUpd = "UPDATE products SET productStatus = 'INA' WHERE productId = :productId;";
        return self::executeNonQuery($sqlUpd, ["productId" => $productId]);
    }

    public static function reactivar(int $productId): bool
    {
        $sqlUpd = "UPDATE products SET productStatus = 'ACT' WHERE productId = :productId;";
        return self::executeNonQuery($sqlUpd, ["productId" => $productId]);
    }

    public static function existeIsbn(string $isbn, int $exceptoId = 0): bool
    {
        $sqlstr = "SELECT productId FROM products WHERE productISBN = :isbn AND productId <> :exceptoId;";
        $row = self::obtenerUnRegistro($sqlstr, ["isbn" => $isbn, "exceptoId" => $exceptoId]);
        return $row ? true : false;
    }

    // Descuenta stock real tras una compra completada. Nunca deja
    // el stock en negativo (GREATEST evita condiciones de carrera
    // groseras, aunque el control fino de reservas ya lo hace
    // Dao\Cart\Cart antes de llegar aquí).
    public static function descontarStock(int $productId, int $cantidad): bool
    {
        $sqlUpd = "UPDATE products
            SET productStock = GREATEST(0, productStock - :cantidad)
            WHERE productId = :productId;";
        return self::executeNonQuery($sqlUpd, ["cantidad" => $cantidad, "productId" => $productId]);
    }
}
