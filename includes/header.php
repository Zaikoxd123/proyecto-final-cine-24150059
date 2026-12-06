<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$usuario = $_SESSION['usuario'] ?? null;
$rol     = $usuario['rol'] ?? '';
$puesto  = strtolower(trim($usuario['puesto'] ?? ''));

$puedeVerPeliculas = ($rol === 'admin' || $rol === 'operador' || $rol === 'auditor');
$puedeVerTaquilla  = ($rol === 'admin' || $rol === 'operador');
$puedeVerDulceria  = ($rol === 'admin' || $rol === 'operador');
$puedeVerReportes  = ($rol === 'admin' || $rol === 'operador' || $rol === 'auditor');
$puedeVerSalas     = ($rol === 'admin');
$puedeVerEmpleados = ($rol === 'admin');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cine - Sistema Web</title>
    <link rel="stylesheet" href="/cine_web/assets/css/styles.css">
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col">
<?php if ($usuario): ?>
<nav class="bg-slate-900 text-white px-6 py-3 flex flex-wrap justify-between items-center gap-4">
    <div class="flex gap-5 items-center">
        <a href="/cine_web/index.php"><img src="/cine_web/assets/img/logo.png" alt="Logo del cine" height="40" style="height:40px; width:auto;"></a>
        <a href="/cine_web/index.php" class="font-bold text-amber-400">Inicio</a>
        <?php if ($puedeVerPeliculas): ?>
            <a href="/cine_web/modules/peliculas/index.php" class="hover:text-amber-300 text-sm">Películas</a>
        <?php endif; ?>
        <?php if ($puedeVerTaquilla): ?>
            <a href="/cine_web/modules/taquilla/index.php" class="hover:text-amber-300 text-sm">Taquilla</a>
        <?php endif; ?>
        <?php if ($puedeVerDulceria): ?>
            <a href="/cine_web/modules/ventas/index.php" class="hover:text-amber-300 text-sm">Dulcería</a>
        <?php endif; ?>
        <?php if ($puedeVerReportes): ?>
            <a href="/cine_web/modules/reportes/reportes.php" class="hover:text-amber-300 text-sm">Reportes</a>
        <?php endif; ?>
        <?php if ($puedeVerSalas): ?>
            <a href="/cine_web/modules/salas/index.php" class="hover:text-amber-300 text-sm">Salas</a>
        <?php endif; ?>
        <?php if ($puedeVerEmpleados): ?>
            <a href="/cine_web/modules/empleados/empleados.php" class="hover:text-amber-300 text-sm">Empleados</a>
        <?php endif; ?>
    </div>
    <div class="flex gap-4 items-center text-sm">
        <span><?= htmlspecialchars($usuario['nombre']) ?> (<?= htmlspecialchars($usuario['rol']) ?>)</span>
        <a href="/cine_web/modules/auth/logout.php" class="bg-rose-600 px-3 py-1 rounded">Salir</a>
    </div>
</nav>
<?php endif; ?>
<main class="flex-1 max-w-6xl w-full mx-auto p-6">