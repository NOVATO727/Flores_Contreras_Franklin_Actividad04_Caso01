<?php
declare(strict_types=1);

final class ServicioCaso
{
    public const ESTADOS = ['Abierto', 'Adjudicado', 'Desierto', 'Anulado'];

    public function __construct(private RepositorioCaso $repo, private Reloj $reloj, private bool $mayorId = false) {}

    public function permite(array $cuenta, int $sede, string ...$roles): bool
    {
        foreach ($cuenta['alcances'] as $alcance) {
            if ((int) $alcance['sede_id'] === $sede && ($roles === [] || in_array($alcance['rol'], $roles, true))) {
                return true;
            }
        }
        return false;
    }

    public function autorizar(array $cuenta, int $sede, string ...$roles): void
    {
        if (!$this->permite($cuenta, $sede, ...$roles)) {
            throw new ErrorCaso('Tu cuenta no tiene permiso para operar en esta sede.', 403);
        }
    }

    public function lote(array $cuenta, int $id, string ...$roles): array
    {
        $lote = $this->repo->buscar($id) ?? throw new ErrorCaso('Lote no encontrado.', 404);
        $this->autorizar($cuenta, (int) $lote['sede_id'], ...$roles);
        return $lote;
    }

    public function crear(array $cuenta, int $sede, string $codigo, string $titulo, int $base, string $cierre): int
    {
        $this->autorizar($cuenta, $sede, 'subastador');
        return $this->transaccion(function () use ($cuenta, $sede, $codigo, $titulo, $base, $cierre): int {
            $ahora = $this->reloj->ahora();
            if ($cierre <= $ahora) {
                throw new ErrorCaso('El cierre del nuevo lote debe ser posterior a la hora actual.', 422);
            }
            try {
                $id = $this->repo->insertarLote($codigo, $sede, $titulo, $base, $cierre);
            } catch (PDOException $error) {
                if (($error->errorInfo[1] ?? null) === 1062) {
                    throw new ErrorCaso('Ya existe un lote con ese código.', 409, $error);
                }
                throw $error;
            }
            $this->repo->movimiento($id, (int) $cuenta['id'], 'crear', null, 'Abierto', $ahora);
            return $id;
        });
    }

    public function ofertar(array $cuenta, int $id, int $centimos): int
    {
        $this->lote($cuenta, $id, 'postor');
        return $this->transaccion(function () use ($cuenta, $id, $centimos): int {
            $lote = $this->bloquear($cuenta, $id, 'postor');
            $ahora = $this->reloj->ahora();
            if ($lote['estado'] !== 'Abierto' || $ahora >= $lote['cierra_en']) {
                throw new ErrorCaso('El plazo de ofertas terminó.', 409);
            }
            if ($centimos < $lote['base_centimos']) {
                throw new ErrorCaso('La oferta debe alcanzar el precio base.', 422);
            }
            return $this->repo->insertarOferta($id, (int) $cuenta['id'], $centimos, $ahora);
        });
    }

    public function cerrar(array $cuenta, int $id): string
    {
        $this->lote($cuenta, $id, 'subastador');
        return $this->transaccion(function () use ($cuenta, $id): string {
            $lote = $this->bloquear($cuenta, $id, 'subastador');
            $ahora = $this->reloj->ahora();
            if ($lote['estado'] !== 'Abierto') {
                throw new ErrorCaso('Este lote ya fue resuelto.', 409);
            }
            if ($ahora < $lote['cierra_en']) {
                throw new ErrorCaso('Todavía no llega la hora de cierre.', 409);
            }
            $ganadora = $this->repo->ofertaGanadora($lote, $this->mayorId);
            $estado = $ganadora === null ? 'Desierto' : 'Adjudicado';
            if ($ganadora !== null) {
                $this->repo->adjudicar($id, (int) $ganadora['id'], $ahora);
            }
            $this->repo->cambiarEstado($id, $estado);
            $this->repo->movimiento($id, (int) $cuenta['id'], 'cerrar', 'Abierto', $estado, $ahora);
            return $estado;
        });
    }

    public function anular(array $cuenta, int $id, string $motivo): void
    {
        $motivo = textoValido($motivo, 200, 'Escribe un motivo de hasta 200 caracteres.');
        $this->lote($cuenta, $id, 'subastador');
        $this->transaccion(function () use ($cuenta, $id, $motivo): void {
            $lote = $this->bloquear($cuenta, $id, 'subastador');
            if ($lote['estado'] !== 'Adjudicado') {
                throw new ErrorCaso('Solo se puede anular un lote adjudicado.', 409);
            }
            $this->repo->cambiarEstado($id, 'Anulado');
            $this->repo->movimiento($id, (int) $cuenta['id'], 'anular', 'Adjudicado', 'Anulado', $this->reloj->ahora(), $motivo);
        });
    }

    public function resumen(array $cuenta, ?int $sede, ?string $estado): array
    {
        if (!in_array('auditoria', array_column($cuenta['alcances'], 'rol'), true)) {
            throw new ErrorCaso('El resumen está disponible para Auditoría.', 403);
        }
        if ($sede !== null) {
            $this->autorizar($cuenta, $sede, 'auditoria');
        }
        if ($estado !== null && !in_array($estado, self::ESTADOS, true)) {
            throw new ErrorCaso('Selecciona un estado válido.', 422);
        }
        return $this->repo->resumen((int) $cuenta['id'], $sede, $estado);
    }

    private function bloquear(array $cuenta, int $id, string $rol): array
    {
        $lote = $this->repo->buscar($id, true) ?? throw new ErrorCaso('Lote no encontrado.', 404);
        $this->autorizar($cuenta, (int) $lote['sede_id'], $rol);
        return $lote;
    }

    private function transaccion(callable $operacion): mixed
    {
        try {
            $this->repo->iniciar();
            $resultado = $operacion();
            $this->repo->confirmar();
            return $resultado;
        } catch (Throwable $error) {
            $this->repo->revertir();
            throw $error;
        }
    }
}
