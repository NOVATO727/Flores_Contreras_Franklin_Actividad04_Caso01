<?php
declare(strict_types=1);

$autocarga = __DIR__ . '/../vendor/autoload.php';
if (!is_file($autocarga)) {
    http_response_code(503);
    exit('Ejecuta composer install en la carpeta del Caso 01.');
}
require $autocarga;

session_name('FRANKSUBASTA01');
session_start(['use_strict_mode' => true, 'cookie_httponly' => true,
    'cookie_samesite' => 'Lax', 'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$_SESSION['token'] ??= bin2hex(random_bytes(32));

try {
    $config = configuracion();
    $repo = new RepositorioPDO(conectar($config));
    $reloj = new Reloj($config['reloj_fijo']);
    (new Controlador($repo, new ServicioCaso($repo, $reloj), $reloj))->atender();
} catch (ErrorCaso $error) {
    http_response_code($error->getCode());
    require __DIR__ . '/../vistas/error.php';
} catch (Throwable $fallo) {
    error_log($fallo->getMessage());
    http_response_code(500);
    $error = new ErrorCaso('No se pudo completar la operación. Intenta nuevamente.', 500);
    require __DIR__ . '/../vistas/error.php';
}
