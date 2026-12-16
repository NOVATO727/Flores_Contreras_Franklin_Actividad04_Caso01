<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

const BASE_PRUEBAS = 'frank_subasta_caso01_pruebas';
$config = configuracion();
$config['base'] = BASE_PRUEBAS;
$config['usuario'] = getenv('SUBASTA_PRUEBAS_USUARIO') ?: 'root';
$config['clave'] = getenv('SUBASTA_PRUEBAS_CLAVE') ?: '';
$pdo = conectar($config);
if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== BASE_PRUEBAS) {
    throw new RuntimeException('La ejecución requiere la base exclusiva de pruebas.');
}
$repo = new RepositorioPDO($pdo);
$fixture = file_get_contents(__DIR__ . '/../sql/02-datos.sql');

function igual(mixed $real, mixed $esperado): void
{
    if ($real !== $esperado) {
        throw new RuntimeException('Esperado ' . json_encode($esperado) . ', obtenido ' . json_encode($real));
    }
}

function rechaza(int $codigo, callable $operacion): void
{
    try {
        $operacion();
    } catch (ErrorCaso $error) {
        igual($error->getCode(), $codigo);
        return;
    }
    throw new RuntimeException('La operación debía ser rechazada.');
}

function reiniciar(PDO $pdo, string $fixture): void
{
    $pdo->beginTransaction();
    try {
        foreach (['movimientos','adjudicaciones','ofertas','lotes','alcances','cuentas','sedes'] as $tabla) {
            $pdo->exec("DELETE FROM $tabla");
        }
        $pdo->exec($fixture);
        $pdo->commit();
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

function estadoMysql(PDO $pdo, int $lote): array
{
    $consultar = static function (string $sql) use ($pdo, $lote): array {
        $consulta = $pdo->prepare($sql);
        $consulta->execute([$lote]);
        return $consulta->fetchAll();
    };
    return [
        'estado' => $consultar('SELECT estado FROM lotes WHERE id=?')[0]['estado'],
        'ofertas' => $consultar('SELECT id,postor_id,importe_centimos,recibida_en FROM ofertas WHERE lote_id=? ORDER BY id'),
        'adjudicaciones' => $consultar('SELECT oferta_ganadora_id FROM adjudicaciones WHERE lote_id=?'),
        'movimientos' => $consultar('SELECT actor_id,accion,estado_anterior,estado_nuevo,motivo,registrado_en FROM movimientos WHERE lote_id=? ORDER BY id'),
    ];
}

function resumenMysql(array $estado): string
{
    $ofertas = implode(', ', array_column($estado['ofertas'], 'id'));
    $adjudicaciones = implode(', ', array_column($estado['adjudicaciones'], 'oferta_ganadora_id'));
    $movimientos = implode(', ', array_column($estado['movimientos'], 'accion'));
    return "estado={$estado['estado']}; ofertas=[$ofertas]; ganadoras=[$adjudicaciones]; movimientos=[$movimientos]";
}

$cierre = new Reloj('2026-12-15 10:00:00.000000');
$servicio = new ServicioCaso($repo, $cierre);
$norte = $repo->cuenta(3);
$sur = $repo->cuenta(4);
$postor = $repo->cuenta(1);
$auditoria = $repo->cuenta(5);

$casos = [
    'P01' => function () use ($servicio,$norte,$pdo): string {
        igual($servicio->cerrar($norte,7), 'Adjudicado');
        $e = estadoMysql($pdo,7);
        igual(array_column($e['adjudicaciones'],'oferta_ganadora_id'), [11]);
        igual(array_column($e['ofertas'],'id'), [11,12]);
        igual(array_column($e['movimientos'],'accion'), ['cerrar']);
        igual((int) $e['movimientos'][0]['actor_id'], 3);
        igual($e['movimientos'][0]['registrado_en'], '2026-12-15 10:00:00.000000');
        return resumenMysql($e);
    },
    'P02' => function () use ($servicio,$postor,$pdo): string {
        $antes = estadoMysql($pdo,7);
        rechaza(409, fn() => $servicio->ofertar($postor,7,13000));
        igual(estadoMysql($pdo,7), $antes);
        return '409 al ofertar a la hora de cierre. ' . resumenMysql($antes);
    },
    'P03' => function () use ($servicio,$norte,$pdo): string {
        igual($servicio->cerrar($norte,8), 'Desierto');
        $e = estadoMysql($pdo,8);
        igual($e['adjudicaciones'], []);
        igual(array_column($e['movimientos'],'accion'), ['cerrar']);
        igual($e['movimientos'][0]['estado_nuevo'], 'Desierto');
        return resumenMysql($e);
    },
    'P04' => function () use ($servicio,$norte,$pdo): string {
        $servicio->cerrar($norte,7);
        $antes = estadoMysql($pdo,7);
        rechaza(409, fn() => $servicio->cerrar($norte,7));
        igual(estadoMysql($pdo,7), $antes);
        return '409 en el segundo cierre. ' . resumenMysql($antes);
    },
    'P05' => function () use ($servicio,$norte,$auditoria,$pdo): string {
        $servicio->cerrar($norte,7);
        igual((int) $servicio->resumen($auditoria,1,'Adjudicado')[0]['vigente_centimos'],12000);
        $servicio->anular($norte,7,'Retiro administrativo del mobiliario.');
        $e = estadoMysql($pdo,7);
        igual($e['estado'],'Anulado');
        igual(array_column($e['adjudicaciones'],'oferta_ganadora_id'),[11]);
        igual(array_column($e['ofertas'],'id'),[11,12]);
        igual(array_column($e['movimientos'],'accion'),['cerrar','anular']);
        igual($e['movimientos'][1]['motivo'],'Retiro administrativo del mobiliario.');
        igual(array_sum(array_column($servicio->resumen($auditoria,1,null),'vigente_centimos')),0);
        return 'Vigente de 12000 a 0 céntimos. ' . resumenMysql($e);
    },
    'P06' => function () use ($servicio,$norte,$sur,$postor,$auditoria,$pdo): string {
        $antes = estadoMysql($pdo,7);
        rechaza(403, fn() => $servicio->cerrar($sur,7));
        igual(estadoMysql($pdo,7),$antes);
        rechaza(403, fn() => $servicio->cerrar($postor,7));
        rechaza(403, fn() => $servicio->cerrar($auditoria,7));
        igual(estadoMysql($pdo,7),$antes);
        igual($servicio->cerrar($norte,7),'Adjudicado');
        return '403 con Sur, postor y Auditoría. Antes y después del rechazo: ' . resumenMysql($antes)
            . '. Con Norte: ' . resumenMysql(estadoMysql($pdo,7));
    },
    'P07' => function () use ($servicio,$norte,$pdo): string {
        $antes = estadoMysql($pdo,7);
        $pdo->exec("CREATE TRIGGER prueba_movimiento_falla BEFORE INSERT ON movimientos FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Fallo controlado P07 en movimiento'");
        try {
            $fallaDetectada = false;
            try {
                $servicio->cerrar($norte,7);
            } catch (PDOException $error) {
                igual($error->errorInfo[0] ?? null,'45000');
                $fallaDetectada = true;
            }
            igual($fallaDetectada,true);
            igual(estadoMysql($pdo,7),$antes);
            igual($pdo->inTransaction(),false);
        } finally {
            $pdo->exec('DROP TRIGGER prueba_movimiento_falla');
        }
        igual($servicio->cerrar($norte,7),'Adjudicado');
        return 'SQLSTATE 45000 y reversión completa: ' . resumenMysql($antes)
            . '. Reintento: ' . resumenMysql(estadoMysql($pdo,7));
    },
    'Variación' => function () use ($repo,$cierre,$sur,$pdo): string {
        $variacion = new ServicioCaso($repo,$cierre,true);
        igual($variacion->cerrar($sur,19),'Adjudicado');
        $e = estadoMysql($pdo,19);
        igual(array_column($e['adjudicaciones'],'oferta_ganadora_id'),[22]);
        igual(array_column($e['ofertas'],'id'),[21,22]);
        return resumenMysql($e);
    },
    'Borde anterior' => function () use ($repo,$postor,$norte,$pdo): string {
        $previo = new ServicioCaso($repo,new Reloj('2026-12-15 09:59:59.999999'));
        rechaza(409,fn() => $previo->cerrar($norte,7));
        rechaza(422,fn() => $previo->ofertar($postor,7,7999));
        $oferta = $previo->ofertar($postor,7,8000);
        $e = estadoMysql($pdo,7);
        igual($e['ofertas'][2]['id'],$oferta);
        igual($e['ofertas'][2]['recibida_en'],'2026-12-15 09:59:59.999999');
        return "Oferta #$oferta aceptada un microsegundo antes del cierre.";
    },
    'Filtros Auditoría' => function () use ($servicio,$auditoria): string {
        $filas = $servicio->resumen($auditoria,1,'Abierto');
        igual(count($filas),1);
        igual((int) $filas[0]['lotes'],2);
        igual((int) $filas[0]['sede_id'],1);
        rechaza(403,fn() => $servicio->resumen($auditoria,2,'Abierto'));
        return 'El resumen filtrado devuelve dos lotes Abierto de Norte. Sur devuelve 403.';
    },
];

$fallos = 0;
foreach ($casos as $nombre => $ejecutar) {
    try {
        reiniciar($pdo, $fixture);
        echo $nombre . ' OK | ' . $ejecutar() . PHP_EOL;
    } catch (Throwable $error) {
        $fallos++;
        fwrite(STDERR, $nombre . ' FALLÓ | ' . $error->getMessage() . PHP_EOL);
    }
}
reiniciar($pdo, $fixture);
exit($fallos === 0 ? 0 : 1);
