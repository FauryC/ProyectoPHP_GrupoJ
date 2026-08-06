-- ============================================================
-- 03_libros.sql
-- Extiende la tabla `products` (ya usada por carretilla/checkout)
-- con los campos propios del negocio: Librería (productos
-- inventariables). No se crea una tabla nueva para no romper
-- las llaves foráneas ya existentes hacia `products.productId`.
-- ============================================================

ALTER TABLE `products`
    ADD COLUMN `productAuthor`     VARCHAR(150) NOT NULL DEFAULT '' AFTER `productName`,
    ADD COLUMN `productISBN`       VARCHAR(20)  NOT NULL DEFAULT '' AFTER `productAuthor`,
    ADD COLUMN `productPublisher`  VARCHAR(150) NOT NULL DEFAULT '' AFTER `productISBN`,
    ADD COLUMN `productCategory`   VARCHAR(50)  NOT NULL DEFAULT '' AFTER `productPublisher`;

ALTER TABLE `products`
    ADD UNIQUE KEY `productISBN_UNIQUE` (`productISBN`),
    ADD KEY `productCategory_idx` (`productCategory`);

-- Datos de ejemplo para poder probar el catálogo sin esperar
-- a que el módulo de administración esté listo.
INSERT INTO `products`
    (`productName`, `productAuthor`, `productISBN`, `productPublisher`, `productCategory`,
     `productDescription`, `productPrice`, `productImgUrl`, `productStock`, `productStatus`)
VALUES
    ('Cien Años de Soledad', 'Gabriel García Márquez', '9780307474728', 'Editorial Sudamericana', 'Novela',
     'Obra cumbre del realismo mágico latinoamericano.', 15.99, 'public/imgs/products/cien-anhos.jpg', 25, 'ACT'),
    ('El Principito', 'Antoine de Saint-Exupéry', '9780156012195', 'Reynal & Hitchcock', 'Infantil',
     'Clásico universal sobre la amistad y la vida.', 9.50, 'public/imgs/products/principito.jpg', 40, 'ACT'),
    ('1984', 'George Orwell', '9780451524935', 'Secker & Warburg', 'Ciencia Ficción',
     'Distopía sobre el totalitarismo y la vigilancia.', 12.75, 'public/imgs/products/1984.jpg', 30, 'ACT');
