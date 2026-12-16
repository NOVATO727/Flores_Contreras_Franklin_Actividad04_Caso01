<?php
declare(strict_types=1);

interface RepositorioCaso
{
    public function iniciar(): void;
    public function confirmar(): void;
    public function revertir(): void;
    public function buscar(int $id, bool $bloquear = false): ?array;
    public function insertarLote(string $codigo, int $sede, string $titulo, int $base, string $cierre): int;
    public function insertarOferta(int $lote, int $postor, int $importe, string $hora): int;
    public function ofertaGanadora(array $lote, bool $mayorId): ?array;
    public function adjudicar(int $lote, int $oferta, string $hora): void;
    public function cambiarEstado(int $lote, string $estado): void;
    public function movimiento(int $lote, int $actor, string $accion, ?string $anterior, string $nuevo, string $hora, ?string $motivo = null): void;
    public function resumen(int $actor, ?int $sede, ?string $estado): array;
}
