<?php
declare(strict_types=1);

return [
    'host' => '127.0.0.1',
    'puerto' => (int) (getenv('SUBASTA_MYSQL_PORT') ?: 3306),
    'base' => getenv('SUBASTA_MYSQL_BASE') ?: 'frank_subasta_caso01',
    'usuario' => getenv('SUBASTA_MYSQL_USUARIO') ?: 'subasta01_app',
    'clave' => getenv('SUBASTA_MYSQL_CLAVE') !== false ? getenv('SUBASTA_MYSQL_CLAVE') : 'Subasta01-solo-local!',
    'reloj_fijo' => getenv('SUBASTA_FECHA_HORA') ?: null,
];
