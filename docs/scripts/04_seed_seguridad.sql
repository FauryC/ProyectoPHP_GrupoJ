-- ============================================================
-- 04_seed_seguridad.sql
-- Roles del negocio (ADMIN / CLIENTE) y permisos (RBAC) sobre
-- los controladores y menús privados del framework.
--
-- Cómo funciona la autorización en este framework (ya incluida):
--   usuario -> roles_usuarios -> roles -> funciones_roles -> funciones
--   - Todo PrivateController exige: usuario autenticado + el rol del
--     usuario debe tener asignada la función tipo 'CTR' con el
--     nombre completo de la clase (namespace incluido).
--   - Todo item del menú privado (nav.config.json -> "private")
--     exige función tipo 'MNU' con el mismo "id" del nav.config.json.
--
-- IMPORTANTE: cada vez que el equipo cree un controlador PRIVADO
-- nuevo o un item de menú privado nuevo, debe agregar su INSERT
-- correspondiente aquí (o usar DEVELOPMENT=1 para que se
-- autoregistre en `funciones`, y luego asignarlo a un rol con un
-- INSERT en `funciones_roles` como los de abajo).
-- ============================================================

-- 1) Roles del negocio
INSERT INTO `roles` (`rolescod`, `rolesdsc`, `rolesest`) VALUES
    ('ADMIN',   'Administrador de la librería', 'ACT'),
    ('CLIENTE', 'Cliente registrado',            'ACT');

-- 2) Funciones (controladores y menús) conocidas hasta ahora.
--    fntyp: CTR = controlador, MNU = item de menú privado, FNC = permiso granular
INSERT INTO `funciones` (`fncod`, `fndsc`, `fnest`, `fntyp`) VALUES
    -- Checkout / Carretilla (ya existente en el framework base)
    ('Controllers\\Checkout\\Checkout', 'Iniciar proceso de pago', 'ACT', 'CTR'),
    ('Controllers\\Checkout\\Accept',   'Confirmar pago (retorno PayPal)', 'ACT', 'CTR'),
    ('Controllers\\Checkout\\Error',    'Error de pago (retorno PayPal)', 'ACT', 'CTR'),
    ('Menu_PaymentCheckout', 'Menú: Carretilla de Compra', 'ACT', 'MNU'),
    ('Menu_Logout', 'Menú: Cerrar Sesión', 'ACT', 'MNU'),

    -- Catálogo (Persona 3): CRUD de administración, requiere sesión + rol.
    -- El catálogo público (Controllers\Tienda\*) NO necesita función
    -- porque hereda de PublicController (acceso libre).
    ('Controllers\\Mnt\\LibroList', 'Listado administrativo de libros', 'ACT', 'CTR'),
    ('Controllers\\Mnt\\LibroForm', 'Alta/edición/baja de libros', 'ACT', 'CTR'),
    ('Menu_LibroAdmin', 'Menú: Administrar Libros', 'ACT', 'MNU');

-- 3) Asignación de funciones a roles.
--    ADMIN: acceso total (se le asignan todas las funciones registradas).
INSERT INTO `funciones_roles` (`rolescod`, `fncod`, `fnrolest`)
    SELECT 'ADMIN', `fncod`, 'ACT' FROM `funciones`;

--    CLIENTE: acceso solo a las funciones propias de un comprador.
INSERT INTO `funciones_roles` (`rolescod`, `fncod`, `fnrolest`) VALUES
    ('CLIENTE', 'Controllers\\Checkout\\Checkout', 'ACT'),
    ('CLIENTE', 'Controllers\\Checkout\\Accept',   'ACT'),
    ('CLIENTE', 'Controllers\\Checkout\\Error',    'ACT'),
    ('CLIENTE', 'Menu_PaymentCheckout', 'ACT'),
    ('CLIENTE', 'Menu_Logout', 'ACT');

-- ============================================================
-- NOTA: el usuario administrador de pruebas NO se crea aquí
-- porque la contraseña debe pasar por el mismo proceso de hash
-- (HMAC + bcrypt) que usa la aplicación. Para crearlo, correr:
--
--     php docs/scripts/seed_admin.php
--
-- Ese script crea admin@libreria.com / Admin123! y le asigna el
-- rol ADMIN automáticamente.
-- ============================================================
