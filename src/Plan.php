<?php
final class Invitacion
{
    public function __construct(public readonly int $id, public readonly int $planId, public readonly string $estado) {}
}

final class Plan
{
    private array $invitaciones = [];
    public function __construct(public readonly int $id) {}
    public function vincular(Invitacion $invitacion): void
    {
        if ($invitacion->planId !== $this->id) throw new InvalidArgumentException('Invitacion de otro plan.');
        $this->invitaciones[$invitacion->id] = $invitacion;
    }
    public function pendientes(): int
    {
        return count(array_filter($this->invitaciones, fn(Invitacion $i) => $i->estado === 'Pendiente'));
    }
}
