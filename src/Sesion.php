<?php

function iniciarSesion(): void
{
    ini_set('session.use_strict_mode', '1');
    session_name(PHP_SAPI === 'cli-server' ? 'spotify09pruebas' : 'spotify09');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
    ]);
    session_start();
    if (!isset($_SESSION['token'])) {
        $_SESSION['token'] = bin2hex(random_bytes(32));
    }
}

function tokenValido($token): bool
{
    return is_string($token) && hash_equals($_SESSION['token'], $token);
}

function autenticar(PDO $pdo, string $usuario, string $clave): bool
{
    $sql = $pdo->prepare('SELECT id, clave_hash FROM cuenta WHERE usuario = ?');
    $sql->execute([$usuario]);
    $fila = $sql->fetch();
    if (!$fila || !password_verify($clave, $fila['clave_hash'])) {
        return false;
    }
    session_regenerate_id(true);
    $_SESSION = ['cuenta_id' => (int) $fila['id'], 'token' => bin2hex(random_bytes(32))];
    return true;
}

function cuentaActual(PDO $pdo): ?array
{
    if (!isset($_SESSION['cuenta_id'])) return null;
    $sql = $pdo->prepare('SELECT c.id, c.usuario, c.rol, c.sede_id, s.nombre AS sede FROM cuenta c JOIN sede s ON s.id = c.sede_id WHERE c.id = ?');
    $sql->execute([$_SESSION['cuenta_id']]);
    $fila = $sql->fetch();
    return $fila ?: null;
}

function cerrarSesion(): void
{
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    session_destroy();
}
