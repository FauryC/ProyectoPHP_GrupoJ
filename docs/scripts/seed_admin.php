<?php

/**
 * Crea (o reactiva) el usuario administrador de pruebas.
 *
 * Se ejecuta como script de línea de comandos, DESDE LA RAÍZ del
 * proyecto, porque reutiliza el autoload y la configuración real
 * de la aplicación (así el password queda hasheado exactamente
 * igual que si el usuario se hubiera registrado desde el sitio):
 *
 *     php docs/scripts/seed_admin.php
 *
 * Credenciales por defecto (cámbialas antes de entregar el
 * proyecto si lo vas a exponer públicamente):
 *   correo:      admin@libreria.com
 *   contraseña:  Admin123!
 */

require __DIR__ . '/../../vendor/autoload.php';

use Dao\Security\Security;
use Dao\Security\Estados;
use Dao\Security\UsuarioTipo;

$ADMIN_EMAIL = "admin@libreria.com";
$ADMIN_PSWD = "Admin123!";
$ADMIN_NAME = "Administrador";

$donenv = new \Utilities\DotEnv(__DIR__ . '/../../parameters.env');
\Utilities\Context::setArrayToContext($donenv->load());

$usuario = Security::getUsuarioByEmail($ADMIN_EMAIL);

if (!$usuario) {
    $id = Security::newUsuario($ADMIN_EMAIL, $ADMIN_PSWD, $ADMIN_NAME);
    if (!$id) {
        fwrite(STDERR, "No se pudo crear el usuario administrador.\n");
        exit(1);
    }
    $usuario = Security::getUsuarioByEmail($ADMIN_EMAIL);
    echo "Usuario administrador creado (usercod={$usuario['usercod']}).\n";
} else {
    echo "El usuario administrador ya existía (usercod={$usuario['usercod']}).\n";
}

Security::asignarRol($usuario["usercod"], "ADMIN");
echo "Rol ADMIN asignado a {$ADMIN_EMAIL}.\n";
echo "Credenciales -> correo: {$ADMIN_EMAIL} / contraseña: {$ADMIN_PSWD}\n";
