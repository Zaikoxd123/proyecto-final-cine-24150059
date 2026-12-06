<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario'])) {
    header('Location: /cine_web/modules/auth/login.php');
    exit;
}

// admin y operador pueden registrar/modificar
function puedeEscribir()
{
    return in_array($_SESSION['usuario']['rol'] ?? '', ['admin', 'operador'], true);
}

function requiereEscritura()
{
    if (!puedeEscribir()) {
        header('Location: /cine_web/index.php');
        exit;
    }
}