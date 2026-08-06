# Simple PHP MVC Orientado a Objetos

Simple PHP MVC OOP es un framework básico y sencillo de MVC diseñado para PHP 7.4 y versiones posteriores. Fue desarrollado a lo largo de varios períodos académicos en el contexto de la asignatura de Desarrollo de Negocios Web. El propósito de este framework es proporcionar una base para la creación de aplicaciones web en PHP, haciendo uso del patrón de diseño Modelo-Vista-Controlador (MVC) y la programación orientada a objetos (OOP). Esto brinda la oportunidad a los estudiantes de comprender cada uno de los componentes del MVC y cómo interactúan entre sí. El diseño se encuentra en un nivel de abstracción muy elemental, lo que permite adquirir los fundamentos y comprender cómo operan los componentes de un MVC, facilitando su comprensión y aplicabilidad en otros frameworks MVC.

## Instalación

1. Ejecutar el comando `composer install` para instalar las dependencias.
  - Nota: Si no tiene instalado composer en su computadora puede descargarlo desde el sitio web oficial [Composer](https://getcomposer.org/download/).
2. Copiar y renombrar el archivo `renameTo_parameters.env` a `parameters.env` y configurar las variables de entorno.
3. En el archivo `parameters.env` modificar la línea `BASE_DIR = ` por la ruta relativa de la carpeta de su proyecto en el servidor web.
    - Ejemplo en WAMP:
        - `BASE_DIR = SimplePHP_MVC_OOP` si la ruta a la carpeta e su proyecto es `C:\wamp64\www\SimplePHP_MVC_OOP`
    - Ejemplo en XAMPP:
        - `BASE_DIR = mvc` si la ruta a la carpeta e su proyecto es `C:\xampp\htdocs\mvc`
        - `BASE_DIR = nw/mvc` si la ruta a la carpeta e su proyecto es `C:\xampp\htdocs\nv\mvc`
    - Ejemplo en MAMP
        - `BASE_DIR = mvc` si la ruta a la carpeta e su proyecto es `\Applications\MAMP\htdocs\mvc`
    - Ejemplo en LAMP
        - `BASE_DIR = mvc` si la ruta a la carpeta e su proyecto es `/var/www/html/mvc`
4. Correr en el Browser la ruta `http://localhost/{BASE_DIR}/index.php` donde `{BASE_DIR}` es el nombre de la carpeta de su proyecto. Nota si su web server corre en otro puerto recuerde agregar el puerto en la ruta. Ejemplo: `http://localhost:8080/{BASE_DIR}/index.php`

## Estructura de directorios

La estructura de directorios del framework es la siguiente:

```
SimplePHP_MVC_OOP
├── src
│   ├── Controllers                         Carpeta que contiene los controladores de la aplicación.
|   |   ├── IController.php                 Interfaz que deben implementar todos los controladores.
|   |   ├── PrivateController.php           Controlador base para las vistas privadas.
|   |   ├── PublicController.php            Controlador base para las vistas públicas.
|   |   ├── PrivateNoAuthException.php      Excepción para vistas privadas sin autorización.
|   |   └── PrivateNoLoggedException.php    Excepción para vistas privadas sin sesión iniciada.
|   ├── Dao                                 Carpeta que contiene los DAOs (Modelos) de la aplicación.
|   |   ├── Dao.php                         Conexion a la base de datos.
|   |   └── Table.php                       Clase base para los DAOs.
|   ├── Utilities                           Clases de utilidad.
|   └── Views
|   |   ├── templates                       Carpeta que contiene las plantillas de las vistas.
|   |   └── Renderer.php                    Clase para renderizar las vistas.
├── public                                  Carpeta pública del proyecto para recursos estáticos.
│   ├── css                                 Carpeta para hojas de estilo.  
│   ├── imgs                                Carpeta para imágenes.
│   └── css_src                             Carpeta para hojas de estilo fuente con LESS.
├── vendor                                  Carpeta para dependencias de composer.
├── .gitignore                              Archivo para ignorar archivos y carpetas en git.
├── composer.json                           Archivo de configuración de composer.
├── index.php                               Archivo de entrada de la aplicación.
├── parameters.env                          Archivo de configuración de variables de entorno.
└── README.md                               Archivo de documentación.
```

## Proyecto: Librería Online

Este proyecto extiende el framework base con una tienda de libros físicos (categoría "Productos Inventariables"), siguiendo la asignación por 5 personas descrita en `docs/`.

### Instalación con Docker (recomendado)

1. Copiar `renameTo_parameters.env` a `parameters.env` (ya viene uno de ejemplo listo para Docker; si lo reemplazas, revisa que `DB_SERVER=db`).
2. Levantar los contenedores:
   ```
   docker compose up -d --build
   ```
3. Al crear el volumen de la base de datos por primera vez, MariaDB ejecuta automáticamente, en orden, todos los scripts de `docs/scripts/*.sql` (00 → 01 → 02 → 03 → 04 → ...). Si necesitas volver a correrlos desde cero: `docker compose down -v` y luego `docker compose up -d` de nuevo.
4. Crear el usuario administrador de pruebas (una sola vez):
   ```
   docker compose exec web php docs/scripts/seed_admin.php
   ```
5. Sitio: http://localhost:8080 — phpMyAdmin: http://localhost:8081 (usuario `root` / `rootpass`, o `libreria_app` / `libreria_app_pass`).

### Instalación con XAMPP

1. Copiar `renameTo_parameters.env` a `parameters.env` y cambiar `DB_SERVER` a `127.0.0.1` (y el usuario/contraseña de tu MySQL local).
2. Crear la base y correr, en orden, los scripts de `docs/scripts/*.sql` desde phpMyAdmin o la consola de MySQL.
3. Copiar/enlazar la carpeta del proyecto dentro de `htdocs`.
4. Correr `composer install` (o `composer dump-autoload` si no hay dependencias externas) para generar `vendor/autoload.php`.
5. Ejecutar `php docs/scripts/seed_admin.php` desde la raíz del proyecto para crear el usuario administrador.

### Esquema de seguridad (resumen)

- **Autenticación:** contraseñas con doble capa `HMAC-SHA256` (salt = `PWD_HASH`) + `bcrypt`. Ver `Dao/Security/Security.php`.
- **Autorización (RBAC):** `usuario → roles_usuarios → roles → funciones_roles → funciones`. Cada controlador privado y cada item de menú privado requiere una fila en `funciones` asignada a un rol activo. Ver `docs/scripts/04_seed_seguridad.sql`.
- **CSRF:** todo formulario que modifica datos debe usar `Utilities\Csrf::generar()` / `Csrf::validar()` (campo oculto `xssToken`).
- **XSS:** el motor de plantillas (`Views\Renderer`) **no escapa HTML automáticamente**. Cualquier dato de usuario que se vuelva a mostrar en una vista debe pasar por `Utilities\Html::e()` antes de entrar al arreglo de datos.
- **Auditoría:** `Dao\Security\Bitacora::registrar()` registra login/logout, intentos fallidos, accesos no autorizados, y debe llamarse también desde los módulos de catálogo, carrito y pagos en los eventos relevantes (crear/editar libro, transacción completada, etc.).

⚠️ **Antes de entregar el proyecto:** cambiar `DEVELOPMENT=0` en `parameters.env`. En modo desarrollo (`DEVELOPMENT=1`) cualquier controlador o menú nuevo se autoregistra en la tabla `funciones` la primera vez que se visita, pero **no** se le asigna ningún permiso automáticamente — igual hay que darlo de alta en `funciones_roles` (ver `docs/scripts/04_seed_seguridad.sql`). Dejar `DEVELOPMENT=1` en producción permite que cualquier ruta inventada quede registrada como función válida sin control.

### Usuario administrador de pruebas

Generado por `docs/scripts/seed_admin.php`:
- correo: `admin@libreria.com`
- contraseña: `Admin123!`
- rol: `ADMIN`

### Pagos (PayPal Sandbox) e Histórico

Para probar el flujo de pago necesitas credenciales de sandbox de
PayPal (https://developer.paypal.com/dashboard/) en `parameters.env`:
`PAYPAL_CLIENT_ID` y `PAYPAL_CLIENT_SECRET`. El flujo completo
(iniciar pago → aprobar/cancelar en PayPal → confirmar → descontar
stock → guardar transacción → limpiar carrito) y el histórico de
compras (`?page=Historial-Transacciones`) están documentados con
pasos de prueba en `docs/TESTING.md`, secciones B.7 a B.9.

