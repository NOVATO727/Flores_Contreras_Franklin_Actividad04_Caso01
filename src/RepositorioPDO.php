<?php
declare(strict_types=1);

final class RepositorioPDO implements RepositorioCaso
{
    public function __construct(private PDO $pdo) {}

    private function consultar(string $sql, array $parametros = []): PDOStatement
    {
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($parametros);
        return $consulta;
    }

    public function iniciar(): void
    {
        $this->pdo->beginTransaction();
    }

    public function confirmar(): void
    {
        $this->pdo->commit();
    }

    public function revertir(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    public function cuentaPorUsuario(string $usuario): ?array
    {
        return $this->consultar('SELECT id, clave_hash FROM cuentas WHERE usuario = ?', [$usuario])->fetch() ?: null;
    }

    public function cuenta(int $id): ?array
    {
        $cuenta = $this->consultar('SELECT id, nombre FROM cuentas WHERE id = ?', [$id])->fetch();
        if (!$cuenta) {
            return null;
        }
        $cuenta['alcances'] = $this->consultar(
            'SELECT a.sede_id, s.nombre AS sede, a.rol FROM alcances a JOIN sedes s ON s.id=a.sede_id
             WHERE a.cuenta_id=? ORDER BY s.nombre, a.rol', [$id]
        )->fetchAll();
        return $cuenta;
    }

    public function lotes(int $cuenta): array
    {
        return $this->consultar(
            'SELECT l.*, s.nombre AS sede FROM lotes l JOIN sedes s ON s.id=l.sede_id
             WHERE EXISTS (SELECT 1 FROM alcances a WHERE a.cuenta_id=? AND a.sede_id=l.sede_id)
             ORDER BY l.cierra_en DESC, l.codigo', [$cuenta]
        )->fetchAll();
    }

    public function buscar(int $id, bool $bloquear = false): ?array
    {
        if ($bloquear) {
            return $this->consultar('SELECT * FROM lotes WHERE id=? FOR UPDATE', [$id])->fetch() ?: null;
        }
        return $this->consultar(
            'SELECT l.*, s.nombre AS sede FROM lotes l JOIN sedes s ON s.id=l.sede_id WHERE l.id=?', [$id]
        )->fetch() ?: null;
    }

    public function insertarLote(string $codigo, int $sede, string $titulo, int $base, string $cierre): int
    {
        $this->consultar(
            'INSERT INTO lotes (codigo,sede_id,titulo,base_centimos,cierra_en) VALUES (?,?,?,?,?)',
            [$codigo,$sede,$titulo,$base,$cierre]
        );
        return (int) $this->pdo->lastInsertId();
    }

    public function insertarOferta(int $lote, int $postor, int $importe, string $hora): int
    {
        $this->consultar(
            'INSERT INTO ofertas (lote_id,postor_id,importe_centimos,recibida_en) VALUES (?,?,?,?)',
            [$lote,$postor,$importe,$hora]
        );
        return (int) $this->pdo->lastInsertId();
    }

    public function ofertas(int $lote, ?int $postor): array
    {
        $sql = 'SELECT o.*, c.nombre AS postor FROM ofertas o JOIN cuentas c ON c.id=o.postor_id WHERE o.lote_id=?';
        $parametros = [$lote];
        if ($postor !== null) {
            $sql .= ' AND o.postor_id=?';
            $parametros[] = $postor;
        }
        return $this->consultar($sql . ' ORDER BY o.recibida_en DESC, o.id DESC', $parametros)->fetchAll();
    }

    public function ofertaGanadora(array $lote, bool $mayorId): ?array
    {
        $ordenId = $mayorId ? 'DESC' : 'ASC';
        return $this->consultar(
            "SELECT id FROM ofertas
             WHERE lote_id=? AND importe_centimos>=? AND recibida_en<?
             ORDER BY importe_centimos DESC, recibida_en ASC, id $ordenId LIMIT 1",
            [$lote['id'], $lote['base_centimos'], $lote['cierra_en']]
        )->fetch() ?: null;
    }

    public function adjudicar(int $lote, int $oferta, string $hora): void
    {
        $this->consultar('INSERT INTO adjudicaciones VALUES (?,?,?)', [$lote,$oferta,$hora]);
    }

    public function resultado(int $lote): ?array
    {
        return $this->consultar(
            'SELECT a.*, o.importe_centimos, c.nombre AS postor FROM adjudicaciones a
             JOIN ofertas o ON o.id=a.oferta_ganadora_id JOIN cuentas c ON c.id=o.postor_id WHERE a.lote_id=?',
            [$lote]
        )->fetch() ?: null;
    }

    public function cambiarEstado(int $lote, string $estado): void
    {
        $this->consultar('UPDATE lotes SET estado=? WHERE id=?', [$estado,$lote]);
    }

    public function movimiento(int $lote, int $actor, string $accion, ?string $anterior, string $nuevo, string $hora, ?string $motivo = null): void
    {
        $this->consultar(
            'INSERT INTO movimientos (lote_id,actor_id,accion,estado_anterior,estado_nuevo,registrado_en,motivo)
             VALUES (?,?,?,?,?,?,?)', [$lote,$actor,$accion,$anterior,$nuevo,$hora,$motivo]
        );
    }

    public function historial(int $lote): array
    {
        return $this->consultar(
            'SELECT m.*, c.nombre AS actor FROM movimientos m JOIN cuentas c ON c.id=m.actor_id
             WHERE m.lote_id=? ORDER BY m.id DESC', [$lote]
        )->fetchAll();
    }

    public function resumen(int $actor, ?int $sede, ?string $estado): array
    {
        $consulta = $this->consultar('CALL resumen_subasta(?,?,?)', [$actor,$sede,$estado]);
        $filas = $consulta->fetchAll();
        $consulta->closeCursor();
        return $filas;
    }
}
