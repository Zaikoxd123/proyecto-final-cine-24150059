<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

$rolActual    = $_SESSION['usuario']['rol'] ?? '';
$puestoActual = strtolower(trim($_SESSION['usuario']['puesto'] ?? ''));

if ($rolActual !== 'admin' && $rolActual !== 'operador' && $rolActual !== 'auditor') {
    header('Location: /cine_web/index.php?msg=' . urlencode('No tienes permiso para acceder a Reportes.'));
    exit;
}

$pdo = obtenerConexionActual();

$fechaInicio = $_GET['fecha_inicio'] ?? '2026-01-01 00:00:00';
$fechaFin    = $_GET['fecha_fin'] ?? '2026-12-31 23:59:59';
$fechaFunc   = $_GET['fecha_func'] ?? '2026-12-05';
$limiteTop   = (int) ($_GET['limite_top'] ?? 5);
if ($limiteTop <= 0) {
    $limiteTop = 5;
}

$error = '';
$reporteVentas = [];
$reporteOcup = [];
$reporteTop = [];
$totalGeneral = 0;

try {
$stmtVentas = $pdo->prepare("CALL sp_reporte_ventas_por_fecha(:fini, :ffin, @total_gen)");
$stmtVentas->execute(['fini' => $fechaInicio, 'ffin' => $fechaFin]);
$reporteVentas = $stmtVentas->fetchAll();
$stmtVentas->closeCursor();
$totalGeneral = $pdo->query("SELECT @total_gen AS total_gen")->fetch()['total_gen'] ?? 0;

$stmtOcup = $pdo->prepare("CALL sp_reporte_ocupacion_funciones(:fecha)");
$stmtOcup->execute(['fecha' => $fechaFunc]);
$reporteOcup = $stmtOcup->fetchAll();
$stmtOcup->closeCursor();

$stmtTop = $pdo->prepare("CALL sp_top_productos_vendidos(:lim)");
$stmtTop->execute(['lim' => $limiteTop]);
$reporteTop = $stmtTop->fetchAll();
$stmtTop->closeCursor();
} catch (PDOException $e) {
    $error = $e->errorInfo[2] ?? 'No se pudo generar el reporte.';
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <div class="bg-white p-6 rounded-xl shadow">
        <h1 class="text-xl font-bold mb-4">Dashboard de Reportes</h1>

        <?php if ($error): ?>
            <div class="bg-rose-100 text-rose-700 p-3 rounded mb-4 text-sm"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div>
                <label class="block text-xs font-medium mb-1">Fecha inicio</label>
                <input type="text" name="fecha_inicio" value="<?= htmlspecialchars($fechaInicio) ?>" class="w-full border rounded p-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Fecha fin</label>
                <input type="text" name="fecha_fin" value="<?= htmlspecialchars($fechaFin) ?>" class="w-full border rounded p-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Fecha funciones</label>
                <input type="date" name="fecha_func" value="<?= htmlspecialchars($fechaFunc) ?>" class="w-full border rounded p-2 text-sm">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full bg-slate-900 text-white py-2 rounded text-sm">Filtrar</button>
            </div>
        </form>

        <h2 class="font-bold text-lg mb-2">Ventas por Canal y Método (Total: $<?= number_format((float) $totalGeneral, 2) ?>)</h2>
        <table class="w-full text-left text-sm mb-6">
            <thead>
                <tr class="border-b bg-slate-50">
                    <th class="p-2">Canal</th>
                    <th class="p-2">Método de Pago</th>
                    <th class="p-2">Ventas</th>
                    <th class="p-2">Monto</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reporteVentas as $rv): ?>
                <tr class="border-b">
                    <td class="p-2"><?= htmlspecialchars($rv['canal'] ?? '') ?></td>
                    <td class="p-2"><?= htmlspecialchars($rv['metodo_pago']) ?></td>
                    <td class="p-2"><?= $rv['total_ventas'] ?></td>
                    <td class="p-2">$<?= number_format((float) $rv['monto_total'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h2 class="font-bold text-lg mb-2">Ocupación de Funciones (<?= htmlspecialchars($fechaFunc) ?>)</h2>
        <table class="w-full text-left text-sm mb-6">
            <thead>
                <tr class="border-b bg-slate-50">
                    <th class="p-2">Película</th>
                    <th class="p-2">Sala</th>
                    <th class="p-2">Capacidad</th>
                    <th class="p-2">Vendidos</th>
                    <th class="p-2">Disponibles</th>
                    <th class="p-2">Ingresos</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reporteOcup as $ro): ?>
                <tr class="border-b">
                    <td class="p-2"><?= htmlspecialchars($ro['pelicula']) ?></td>
                    <td class="p-2"><?= $ro['numero_sala'] ?></td>
                    <td class="p-2"><?= $ro['capacidad'] ?></td>
                    <td class="p-2"><?= $ro['boletos_vendidos'] ?></td>
                    <td class="p-2"><?= $ro['asientos_disponibles'] ?></td>
                    <td class="p-2">$<?= number_format((float) $ro['ingresos_boletos'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h2 class="font-bold text-lg mb-2">Top Productos Vendidos</h2>
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b bg-slate-50">
                    <th class="p-2">Producto</th>
                    <th class="p-2">Categoría</th>
                    <th class="p-2">Unidades</th>
                    <th class="p-2">Importe</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reporteTop as $rt): ?>
                <tr class="border-b">
                    <td class="p-2"><?= htmlspecialchars($rt['nombre']) ?></td>
                    <td class="p-2"><?= htmlspecialchars($rt['categoria']) ?></td>
                    <td class="p-2"><?= $rt['unidades_vendidas'] ?></td>
                    <td class="p-2">$<?= number_format((float) $rt['importe_total'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>