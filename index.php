<?php
require_once __DIR__ . '/includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$usuario = $_SESSION['usuario'] ?? null;
$rol     = strtolower(trim((string)($usuario['rol'] ?? '')));
$puesto  = (string)($usuario['puesto'] ?? '');

$puedeVerPeliculas = in_array($rol, ['admin', 'operador', 'auditor'], true);
$puedeVerTaquilla  = in_array($rol, ['admin', 'operador'], true);
$puedeVerDulceria  = in_array($rol, ['admin', 'operador'], true);
$puedeVerReportes  = in_array($rol, ['admin', 'operador', 'auditor'], true);
$puedeVerSalas     = ($rol === 'admin');
$puedeVerEmpleados = ($rol === 'admin');

require_once __DIR__ . '/includes/header.php';
?>

<div class="bg-white rounded-xl shadow p-6 sm:p-8 space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold text-slate-900">Sistema del Cine</h1>
        <p class="text-sm text-slate-600">
            Usuario: <strong class="text-slate-800"><?= htmlspecialchars((string)($usuario['nombre'] ?? '')) ?></strong>
            <?php if ($puesto !== ''): ?>
                | Puesto: <strong class="text-slate-800"><?= htmlspecialchars($puesto) ?></strong>
            <?php endif; ?>
            | Rol: <strong class="text-slate-800"><?= htmlspecialchars((string)($usuario['rol'] ?? '')) ?></strong>
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <?php if ($puedeVerPeliculas): ?>
            <a href="/cine_web/modules/peliculas/index.php"
               class="block bg-white border border-slate-200 rounded-lg p-5 hover:border-amber-400 transition">
                <div class="font-bold text-slate-900">Películas</div>
                <div class="text-sm text-slate-500">Ver, agregar, editar y desactivar películas.</div>
            </a>
        <?php endif; ?>

        <?php if ($puedeVerTaquilla): ?>
            <a href="/cine_web/modules/taquilla/index.php"
               class="block bg-white border border-slate-200 rounded-lg p-5 hover:border-amber-400 transition">
                <div class="font-bold text-slate-900">Taquilla</div>
                <div class="text-sm text-slate-500">Comprar boletos para funciones.</div>
            </a>
        <?php endif; ?>

        <?php if ($puedeVerDulceria): ?>
            <a href="/cine_web/modules/ventas/index.php"
               class="block bg-white border border-slate-200 rounded-lg p-5 hover:border-amber-400 transition">
                <div class="font-bold text-slate-900">Ventas de Dulcería</div>
                <div class="text-sm text-slate-500">Registrar ventas y descontar stock.</div>
            </a>
        <?php endif; ?>

        <?php if ($puedeVerReportes): ?>
            <a href="/cine_web/modules/reportes/reportes.php"
               class="block bg-white border border-slate-200 rounded-lg p-5 hover:border-amber-400 transition">
                <div class="font-bold text-slate-900">Reportes</div>
                <div class="text-sm text-slate-500">Consultar procedimientos almacenados.</div>
            </a>
        <?php endif; ?>

        <?php if ($puedeVerSalas): ?>
            <a href="/cine_web/modules/salas/index.php"
               class="block bg-white border border-slate-200 rounded-lg p-5 hover:border-amber-400 transition">
                <div class="font-bold text-slate-900">Salas</div>
                <div class="text-sm text-slate-500">Agregar, editar y consultar capacidad de salas.</div>
            </a>
        <?php endif; ?>

        <?php if ($puedeVerEmpleados): ?>
            <a href="/cine_web/modules/empleados/empleados.php"
               class="block bg-white border border-slate-200 rounded-lg p-5 hover:border-amber-400 transition">
                <div class="font-bold text-slate-900">Empleados</div>
                <div class="text-sm text-slate-500">Gestionar empleados, puestos y accesos.</div>
            </a>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>