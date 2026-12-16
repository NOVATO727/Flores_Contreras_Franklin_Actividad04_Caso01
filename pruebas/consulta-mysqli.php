<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

try {
    $argumento = $argv[1] ?? 'L-007';
    if (!preg_match('/\AL-[0-9]{3,14}\z/', $argumento)) {
        throw new RuntimeException('Usa un código como L-007.');
    }
    $config = configuracion();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conexion = new mysqli($config['host'], getenv('SUBASTA_LECTURA_USUARIO') ?: 'subasta01_lectura',
        getenv('SUBASTA_LECTURA_CLAVE') ?: 'Consulta01-solo-local!', $config['base'], $config['puerto']);
    $conexion->set_charset('utf8mb4');
    $consulta = $conexion->prepare(
        'SELECT l.codigo, s.nombre AS sede, l.base_centimos, l.estado, l.cierra_en,
                a.oferta_ganadora_id, o.importe_centimos
         FROM lotes l JOIN sedes s ON s.id=l.sede_id
         LEFT JOIN adjudicaciones a ON a.lote_id=l.id
         LEFT JOIN ofertas o ON o.lote_id=l.id AND o.id=a.oferta_ganadora_id
         WHERE l.codigo=?'
    );
    $consulta->bind_param('s',$argumento);
    $consulta->execute();
    $lote = $consulta->get_result()->fetch_assoc();
    if (!$lote) {
        throw new RuntimeException('Lote no encontrado.');
    }
    echo json_encode(['base' => $config['base'], 'lote' => $lote],
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
