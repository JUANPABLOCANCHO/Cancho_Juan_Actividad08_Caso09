<?php

function basePruebasWeb(): ?string
{
    if (PHP_SAPI !== 'cli-server') return null;
    $base = getenv('SPOTIFY_BASE_PRUEBAS');
    if ($base === false || !preg_match('/^spotify_caso09_pruebas_[a-f0-9]{8}$/D', $base)) {
        throw new RuntimeException('El servidor de pruebas requiere una base aislada válida.');
    }
    if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
        throw new RuntimeException('Servidor de pruebas solo local.');
    }
    return $base;
}

function conectar(): PDO
{
    $base = basePruebasWeb() ?? 'spotify_caso09';
    return new PDO(
        'mysql:host=127.0.0.1;port=3306;dbname='.$base.';charset=utf8mb4',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
         PDO::ATTR_EMULATE_PREPARES => false]
    );
}
