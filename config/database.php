<?php

function conectarSegunRol($rol = null)
{
    $host = '127.0.0.1';
    $port = '3306';
    $db   = 'cine_db';

    if ($rol === 'admin') {
        $user = 'cine_admin';
        $pass = 'AdminCine#2026';
    } elseif ($rol === 'operador') {
        $user = 'cine_operador';
        $pass = 'OperadorCine#2026';
    } elseif ($rol === 'auditor') {
        $user = 'cine_auditor';
        $pass = 'AuditorCine#2026';
    } else {
        $user = 'app_login';
        $pass = 'AppLogin#2026';
    }

    $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";

    return new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}