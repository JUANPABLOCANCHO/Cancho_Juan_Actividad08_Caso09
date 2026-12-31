<?php

interface RepositorioConfirmacion
{
    public function iniciar(): void;
    public function confirmar(): void;
    public function revertir(): void;
    public function fila(string $sql, array $datos = []): ?array;
    public function filas(string $sql, array $datos = []): array;
    public function escribir(string $sql, array $datos = []): void;
    public function ultimoId(): int;
}

final class RepositorioPDO implements RepositorioConfirmacion
{
    public function __construct(private PDO $pdo) {}
    public function iniciar(): void { $this->pdo->beginTransaction(); }
    public function confirmar(): void { $this->pdo->commit(); }
    public function revertir(): void
    {
        if ($this->pdo->inTransaction()) $this->pdo->rollBack();
    }
    private function consulta(string $sql, array $datos): PDOStatement
    {
        $q = $this->pdo->prepare($sql);
        $q->execute($datos);
        return $q;
    }
    public function fila(string $sql, array $datos = []): ?array
    {
        return $this->consulta($sql, $datos)->fetch() ?: null;
    }
    public function filas(string $sql, array $datos = []): array
    {
        return $this->consulta($sql, $datos)->fetchAll();
    }
    public function escribir(string $sql, array $datos = []): void
    {
        $this->consulta($sql, $datos);
    }
    public function ultimoId(): int { return (int) $this->pdo->lastInsertId(); }
}
