<?php
declare(strict_types=1);

final class Reloj
{
    private DateTimeZone $zona;

    public function __construct(private ?string $fijo = null)
    {
        $this->zona = new DateTimeZone('America/Lima');
    }

    public function ahora(): string
    {
        return (new DateTimeImmutable($this->fijo ?? 'now', $this->zona))->format('Y-m-d H:i:s.u');
    }

    public function cierre(mixed $dato): string
    {
        $dato = is_string($dato) ? $dato : '';
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $dato, $this->zona);
        if (!$fecha || $fecha->format('Y-m-d\TH:i') !== $dato || $fecha->format('Y') < '1000') {
            throw new ErrorCaso('Indica una fecha y hora válidas para el cierre.', 422);
        }
        return $fecha->format('Y-m-d H:i:s.u');
    }

    public function fijo(): bool
    {
        return $this->fijo !== null;
    }
}
