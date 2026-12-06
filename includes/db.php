<?php
require_once __DIR__ . '/../config/database.php';

function obtenerConexionActual()
{
    $rol = $_SESSION['usuario']['rol'] ?? 'app_login';
    return conectarSegunRol($rol);
}