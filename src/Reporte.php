<?php

function fechaValida(string $fecha): bool
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
    return $d !== false && $d->format('Y-m-d') === $fecha;
}

function resumenLocal(PDO $pdo, array $cuenta, string $desde, string $hasta): array
{
    if ($cuenta['rol'] !== 'auditoria') throw new LogicException('Acceso restringido.');
    $q = $pdo->prepare('CALL resumen_local(?, ?, ?, ?)');
    $q->execute([$cuenta['id'], $cuenta['sede_id'], $desde, $hasta]);
    $filas = $q->fetchAll();
    $q->closeCursor();
    return $filas;
}

abstract class Reporte
{
    protected const COLUMNAS = ['sede','fecha','solicitud','plan','integrantes','disponibles','resultado'];
    protected const TITULOS = ['Sede','Fecha','Solicitud','Plan','Integrantes','Cupos libres','Resultado'];

    public function __construct(protected array $filas) {}

    protected function valores(array $fila): array
    {
        return array_map(fn($columna) => $fila[$columna], self::COLUMNAS);
    }

    protected function total(): array
    {
        return ['TOTAL', '', count($this->filas), '', array_sum(array_column($this->filas, 'integrantes')), array_sum(array_column($this->filas, 'disponibles')), ''];
    }

    abstract public function mostrar(): void;
}

final class ReporteHTML extends Reporte
{
    public function mostrar(): void
    {
        echo '<div class="tabla"><table><thead><tr>';
        foreach (self::TITULOS as $titulo) echo '<th>'.e($titulo).'</th>';
        echo '</tr></thead><tbody>';
        if (!$this->filas) echo '<tr><td colspan="7">No hay confirmaciones en el periodo.</td></tr>';
        foreach ($this->filas as $fila) {
            echo '<tr>';
            foreach ($this->valores($fila) as $dato) echo '<td>'.e($dato).'</td>';
            echo '</tr>';
        }
        echo '</tbody><tfoot><tr>';
        foreach ($this->total() as $dato) echo '<th>'.e($dato).'</th>';
        echo '</tr></tfoot></table></div>';
    }
}

final class ReporteCSV extends Reporte
{
    public function mostrar(): void
    {
        $salida = fopen('php://output', 'w');
        fputcsv($salida, self::TITULOS, ',', '"', '');
        foreach ($this->filas as $fila) {
            $datos = array_map(function ($dato) {
                if (is_string($dato) && preg_match('/^[\s]*[=+\-@]/u', $dato)) return "'".$dato;
                return $dato;
            }, $this->valores($fila));
            fputcsv($salida, $datos, ',', '"', '');
        }
        fputcsv($salida, $this->total(), ',', '"', '');
        fclose($salida);
    }
}
