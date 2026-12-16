<?php
declare(strict_types=1);

function configuracion(): array
{
    $base = require __DIR__ . '/../config/ejemplo.php';
    $local = __DIR__ . '/../config/local.php';
    return is_file($local) ? array_replace($base, require $local) : $base;
}

function conectar(array $config): PDO
{
    return new PDO(
        "mysql:host={$config['host']};port={$config['puerto']};dbname={$config['base']};charset=utf8mb4",
        $config['usuario'],
        $config['clave'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
}

function escapar(string|int $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function idValido(mixed $valor): int
{
    $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
    if ($id === false) {
        throw new ErrorCaso('Identificador inválido.', 422);
    }
    return $id;
}

function textoValido(mixed $valor, int $maximo, string $mensaje): string
{
    $valor = is_string($valor) ? trim($valor) : '';
    if ($valor === '' || !mb_check_encoding($valor, 'UTF-8') || mb_strlen($valor) > $maximo) {
        throw new ErrorCaso($mensaje, 422);
    }
    return $valor;
}

function importe(mixed $valor): int
{
    if (!is_string($valor) || !preg_match('/\A([0-9]{1,7})(?:[.,]([0-9]{1,2}))?\z/', trim($valor), $m)) {
        throw new ErrorCaso('Ingresa un importe con hasta dos decimales.', 422);
    }
    $centimos = (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
    if ($centimos === 0) {
        throw new ErrorCaso('El importe debe ser mayor que cero.', 422);
    }
    return $centimos;
}

function soles(int|string $valor): string
{
    $centimos = (int) $valor;
    return 'S/ ' . number_format(intdiv($centimos, 100), 0, '.', ' ') . '.' . sprintf('%02d', $centimos % 100);
}

function fechaVisible(string $fecha): string
{
    $instante = new DateTimeImmutable($fecha, new DateTimeZone('America/Lima'));
    return $instante->format('d/m/Y H:i:s');
}

final class ErrorCaso extends RuntimeException {}
