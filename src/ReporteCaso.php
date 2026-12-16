<?php
declare(strict_types=1);

abstract class ReporteCaso
{
    protected const COLUMNAS = ['Sede', 'Estado', 'Lotes', 'Adjudicación vigente'];

    abstract public function render(array $filas): void;
}

final class ReporteVista extends ReporteCaso
{
    public function render(array $filas): void
    {
        $columnas = self::COLUMNAS;
        require __DIR__ . '/../vistas/tabla-resumen.php';
    }
}

final class ReporteCsv extends ReporteCaso
{
    public function render(array $filas): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="resumen-subasta.csv"');
        $salida = fopen('php://output', 'wb');
        fwrite($salida, "\xEF\xBB\xBF");
        $columnas = self::COLUMNAS;
        $columnas[3] .= ' (céntimos)';
        fputcsv($salida, $columnas, ';', '"', '');
        foreach ($filas as $fila) {
            $sede = $fila['sede'];
            if (preg_match('/\A[\s]*[=+@-]/u', $sede)) {
                $sede = "'" . $sede;
            }
            fputcsv($salida, [$sede,$fila['estado'],$fila['lotes'],$fila['vigente_centimos']], ';', '"', '');
        }
        fclose($salida);
    }
}
