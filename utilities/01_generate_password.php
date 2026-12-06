<?php
// Uso (consola): php utilities/01_generate_password.php "MiContraseña"
// Imprime el hash para guardarlo en empleados.password_hash

if (PHP_SAPI !== 'cli') {
    exit('Ejecutar solo desde consola.');
}

if ($argc < 2) {
    exit("Uso: php 01_generate_password.php \"contraseña\"\n");
}

echo password_hash($argv[1], PASSWORD_DEFAULT) . PHP_EOL;
