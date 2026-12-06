<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($pdo) && function_exists('obtenerConexionActual')) {
    $pdo = obtenerConexionActual();
}

$rol = $_SESSION['usuario']['rol'] ?? ($_SESSION['rol'] ?? ($_SESSION['usuario_rol'] ?? 'auditor'));
$rol = strtolower(trim((string)$rol));

$puedeBonificar = in_array($rol, ['admin', 'operador'], true);
$puedeVerAuditoria = in_array($rol, ['admin', 'auditor'], true);

$fechaInicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fechaFin = $_GET['fecha_fin'] ?? date('Y-m-d');
$fechaFunciones = $_GET['fecha_funciones'] ?? '';
$topProductos = isset($_GET['top_productos']) ? max(1, min(50, (int)$_GET['top_productos'])) : 5;

$mensajeBonificacion = '';
$errorBonificacion = '';
$resultadoBonificacion = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'bonificar_puntos') {
    if (!$puedeBonificar) {
        $errorBonificacion = 'Tu rol actual no tiene permisos para bonificar puntos.';
    } else {
        $minPuntos = isset($_POST['min_puntos']) ? max(0, (int)$_POST['min_puntos']) : 0;
        $puntosExtra = isset($_POST['puntos_extra']) ? (int)$_POST['puntos_extra'] : 0;

        if ($puntosExtra <= 0) {
            $errorBonificacion = 'Ingresa una cantidad de puntos extra mayor que cero.';
        } else {
            try {
                $stmtSp = $pdo->prepare('CALL sp_puntos_clientes_por_rango(:p_min_puntos, :p_bono, @p_clientes_actualizados)');
                $stmtSp->execute([
                    ':p_min_puntos' => $minPuntos,
                    ':p_bono' => $puntosExtra,
                ]);
                while ($stmtSp->nextRowset()) {
                    // Consumir conjuntos de resultados previos si existieran
                }
                $stmtSp->closeCursor();

                $totalActualizados = (int)$pdo->query('SELECT COALESCE(@p_clientes_actualizados, 0)')->fetchColumn();
                $resultadoBonificacion = [
                    [
                        'clientes_actualizados' => $totalActualizados,
                        'min_puntos' => $minPuntos,
                        'bono_aplicado' => $puntosExtra,
                    ],
                ];
                $mensajeBonificacion = "Bonificación ejecutada correctamente. Clientes actualizados: {$totalActualizados}.";
            } catch (Throwable $e) {
                $errorBonificacion = 'Error al ejecutar sp_puntos_clientes_por_rango: ' . $e->getMessage();
            }
        }
    }
}

$ventasPorDia = [];
$topDulceria = [];
$funcionesResumen = [];
$auditoriaRows = [];
$errorConsulta = '';

try {
    if (!($pdo instanceof PDO)) {
        throw new RuntimeException('No se pudo obtener una conexión PDO válida desde obtenerConexionActual().');
    }

    $sqlVentas = "
        SELECT DATE(fecha_hora) AS dia, COUNT(*) AS total_ventas, COALESCE(SUM(total), 0) AS monto_total
        FROM ventas
        WHERE DATE(fecha_hora) BETWEEN :inicio AND :fin
        GROUP BY DATE(fecha_hora)
        ORDER BY dia DESC
    ";
    $stmtVentas = $pdo->prepare($sqlVentas);
    $stmtVentas->execute([
        ':inicio' => $fechaInicio,
        ':fin' => $fechaFin,
    ]);
    $ventasPorDia = $stmtVentas->fetchAll(PDO::FETCH_ASSOC);

    $sqlTop = "
        SELECT p.nombre AS producto,
               COALESCE(SUM(dvp.cantidad), 0) AS unidades_vendidas,
               COALESCE(SUM(dvp.cantidad * dvp.precio_unitario), 0) AS total_generado
        FROM detalle_venta_producto dvp
        INNER JOIN productos p ON p.id_producto = dvp.id_producto
        INNER JOIN ventas v ON v.id_venta = dvp.id_venta
        WHERE DATE(v.fecha_hora) BETWEEN :inicio AND :fin
        GROUP BY p.id_producto, p.nombre
        ORDER BY unidades_vendidas DESC
        LIMIT :limite
    ";
    $stmtTop = $pdo->prepare($sqlTop);
    $stmtTop->bindValue(':inicio', $fechaInicio, PDO::PARAM_STR);
    $stmtTop->bindValue(':fin', $fechaFin, PDO::PARAM_STR);
    $stmtTop->bindValue(':limite', $topProductos, PDO::PARAM_INT);
    $stmtTop->execute();
    $topDulceria = $stmtTop->fetchAll(PDO::FETCH_ASSOC);

    if ($fechaFunciones !== '') {
        $sqlFunc = "
            SELECT f.id_funcion,
                   pel.titulo AS pelicula,
                   CONCAT('Sala ', s.numero, ' (', s.tipo, ')') AS sala,
                   f.fecha_hora_inicio,
                   f.formato,
                   f.idioma,
                   f.precio_base
            FROM funciones f
            INNER JOIN peliculas pel ON pel.id_pelicula = f.id_pelicula
            INNER JOIN salas s ON s.id_sala = f.id_sala
            WHERE DATE(f.fecha_hora_inicio) = :fecha_func
            ORDER BY f.fecha_hora_inicio ASC
        ";
        $stmtFunc = $pdo->prepare($sqlFunc);
        $stmtFunc->execute([':fecha_func' => $fechaFunciones]);
        $funcionesResumen = $stmtFunc->fetchAll(PDO::FETCH_ASSOC);
    }

    if ($puedeVerAuditoria) {
        $stmtAud = $pdo->query("
            SELECT *
            FROM auditoria_sistema
            ORDER BY 1 DESC
            LIMIT 30
        ");
        $auditoriaRows = $stmtAud->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    $errorConsulta = 'Error al cargar reportes: ' . $e->getMessage();
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container mx-auto px-4 py-6 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-xl font-bold mb-4">Dashboard de Reportes</h1>
        <span class="text-sm px-3 py-1 rounded bg-gray-100 text-gray-800">
            Rol actual: <strong><?= htmlspecialchars($rol, ENT_QUOTES, 'UTF-8') ?></strong>
        </span>
    </div>

    <?php if ($errorConsulta !== ''): ?>
        <div class="p-4 rounded bg-red-100 text-red-800 border border-red-300">
            <?= htmlspecialchars($errorConsulta, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4 bg-white p-4 rounded shadow">
        <div>
            <label class="block text-sm font-medium mb-1">Fecha inicio</label>
            <input type="date" name="fecha_inicio" value="<?= htmlspecialchars($fechaInicio, ENT_QUOTES, 'UTF-8') ?>" class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Fecha fin</label>
            <input type="date" name="fecha_fin" value="<?= htmlspecialchars($fechaFin, ENT_QUOTES, 'UTF-8') ?>" class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Fecha funciones</label>
            <input type="date" name="fecha_funciones" value="<?= htmlspecialchars($fechaFunciones, ENT_QUOTES, 'UTF-8') ?>" class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Top productos</label>
            <input type="number" name="top_productos" min="1" max="50" value="<?= (int)$topProductos ?>" class="w-full border rounded px-3 py-2">
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full bg-blue-600 text-white font-semibold py-2 px-4 rounded hover:bg-blue-700">
                Filtrar
            </button>
        </div>
    </form>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white p-4 rounded shadow">
            <h2 class="text-lg font-semibold mb-3">Ventas por Día</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm border">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="p-2 text-left border">Fecha</th>
                            <th class="p-2 text-left border">Ventas</th>
                            <th class="p-2 text-left border">Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ventasPorDia)): ?>
                            <tr><td colspan="3" class="p-3 text-center text-gray-500">Sin ventas en el rango seleccionado.</td></tr>
                        <?php else: ?>
                            <?php foreach ($ventasPorDia as $fila): ?>
                                <tr>
                                    <td class="p-2 border"><?= htmlspecialchars((string)$fila['dia'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-2 border"><?= (int)$fila['total_ventas'] ?></td>
                                    <td class="p-2 border">$<?= number_format((float)$fila['monto_total'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="bg-white p-4 rounded shadow">
            <h2 class="text-lg font-semibold mb-3">Top <?= (int)$topProductos ?> Productos</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm border">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="p-2 text-left border">Producto</th>
                            <th class="p-2 text-left border">Unidades</th>
                            <th class="p-2 text-left border">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($topDulceria)): ?>
                            <tr><td colspan="3" class="p-3 text-center text-gray-500">Sin datos de productos en el rango.</td></tr>
                        <?php else: ?>
                            <?php foreach ($topDulceria as $item): ?>
                                <tr>
                                    <td class="p-2 border"><?= htmlspecialchars((string)$item['producto'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-2 border"><?= (int)$item['unidades_vendidas'] ?></td>
                                    <td class="p-2 border">$<?= number_format((float)$item['total_generado'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <?php if ($fechaFunciones !== ''): ?>
        <section class="bg-white p-4 rounded shadow">
            <h2 class="text-lg font-semibold mb-3">Funciones del <?= htmlspecialchars($fechaFunciones, ENT_QUOTES, 'UTF-8') ?></h2>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm border">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="p-2 text-left border">Película</th>
                            <th class="p-2 text-left border">Sala</th>
                            <th class="p-2 text-left border">Inicio</th>
                            <th class="p-2 text-left border">Formato</th>
                            <th class="p-2 text-left border">Idioma</th>
                            <th class="p-2 text-left border">Precio base</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($funcionesResumen)): ?>
                            <tr><td colspan="6" class="p-3 text-center text-gray-500">No hay funciones en esa fecha.</td></tr>
                        <?php else: ?>
                            <?php foreach ($funcionesResumen as $fn): ?>
                                <tr>
                                    <td class="p-2 border"><?= htmlspecialchars((string)$fn['pelicula'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-2 border"><?= htmlspecialchars((string)$fn['sala'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-2 border"><?= htmlspecialchars((string)$fn['fecha_hora_inicio'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-2 border"><?= htmlspecialchars((string)($fn['formato'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-2 border"><?= htmlspecialchars((string)($fn['idioma'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-2 border">$<?= number_format((float)($fn['precio_base'] ?? 0), 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <section class="bg-white p-4 rounded shadow">
        <h2 class="text-lg font-semibold mb-3">Bonificar Puntos a Clientes (Cursor)</h2>

        <?php if ($mensajeBonificacion !== ''): ?>
            <div class="mb-3 p-3 rounded bg-green-100 text-green-800 border border-green-300">
                <?= htmlspecialchars($mensajeBonificacion, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($errorBonificacion !== ''): ?>
            <div class="mb-3 p-3 rounded bg-red-100 text-red-800 border border-red-300">
                <?= htmlspecialchars($errorBonificacion, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($puedeBonificar): ?>
            <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <input type="hidden" name="accion" value="bonificar_puntos">
                <div>
                    <label class="block text-sm font-medium mb-1">Mínimo de puntos</label>
                    <input type="number" name="min_puntos" min="0" value="0" required class="w-full border rounded px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Puntos extra (bono)</label>
                    <input type="number" name="puntos_extra" min="1" value="50" required class="w-full border rounded px-3 py-2">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full bg-emerald-600 text-white font-semibold py-2 px-4 rounded hover:bg-emerald-700">
                        Bonificar Puntos
                    </button>
                </div>
            </form>
        <?php else: ?>
            <p class="text-sm text-gray-600">Solo los roles <strong>admin</strong> y <strong>operador</strong> pueden bonificar puntos.</p>
        <?php endif; ?>

        <?php if (!empty($resultadoBonificacion)): ?>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full text-sm border">
                    <thead class="bg-gray-100">
                        <tr>
                            <?php foreach (array_keys($resultadoBonificacion[0]) as $col): ?>
                                <th class="p-2 text-left border"><?= htmlspecialchars((string)$col, ENT_QUOTES, 'UTF-8') ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($resultadoBonificacion as $row): ?>
                            <tr>
                                <?php foreach ($row as $val): ?>
                                    <td class="p-2 border"><?= htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="bg-white p-4 rounded shadow">
        <h2 class="text-lg font-semibold mb-3">Bitácora de Auditoría del Sistema</h2>
        <?php if (!$puedeVerAuditoria): ?>
            <p class="text-sm text-gray-600">La bitácora de auditoría solo está disponible para los roles <strong>admin</strong> y <strong>auditor</strong>.</p>
        <?php elseif (empty($auditoriaRows)): ?>
            <p class="text-sm text-gray-500">No hay registros en <code>auditoria_sistema</code>.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm border">
                    <thead class="bg-gray-100">
                        <tr>
                            <?php foreach (array_keys($auditoriaRows[0]) as $col): ?>
                                <th class="p-2 text-left border"><?= htmlspecialchars((string)$col, ENT_QUOTES, 'UTF-8') ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($auditoriaRows as $log): ?>
                            <tr>
                                <?php foreach ($log as $val): ?>
                                    <td class="p-2 border"><?= htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>