-- IF NOT EXISTS: en Docker, MYSQL_DATABASE ya crea el schema
-- "ecommerce" antes de correr estos scripts; en XAMPP/import
-- manual, este script la crea desde cero. De cualquier forma
-- no debe fallar.
CREATE SCHEMA IF NOT EXISTS `ecommerce` DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci;
USE `ecommerce`;
