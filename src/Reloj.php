<?php

final class Reloj
{
    private ?DateTimeImmutable $horaPrueba;

    public function __construct(?DateTimeImmutable $horaPrueba = null)
    {
        $this->horaPrueba = $horaPrueba;
    }

    public function ahora(): DateTimeImmutable
    {
        return $this->horaPrueba ?? new DateTimeImmutable('now', new DateTimeZone('America/Lima'));
    }

    public function vigente(string $vence): bool
    {
        $limite = new DateTimeImmutable($vence, new DateTimeZone('America/Lima'));
        return $this->ahora() < $limite;
    }
}
