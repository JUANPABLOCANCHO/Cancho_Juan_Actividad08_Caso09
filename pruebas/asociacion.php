<?php
require_once __DIR__.'/../src/Plan.php';
$p = new Plan(1);
$i = new Invitacion(1,1,'Pendiente');
$p->vincular($i);
$p->vincular(new Invitacion(2,1,'Usada'));
if ($p->pendientes() !== 1) throw new RuntimeException('Conteo incorrecto');
try { $p->vincular(new Invitacion(3,2,'Pendiente')); throw new RuntimeException('Vinculo indebido'); }
catch (InvalidArgumentException $e) { echo "OK R1: solo invitaciones del plan; pendiente=1\n"; }
