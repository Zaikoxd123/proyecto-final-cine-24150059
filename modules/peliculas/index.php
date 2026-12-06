<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';

$rolActual    = $_SESSION['usuario']['rol'] ?? '';
$puestoActual = strtolower(trim($_SESSION['usuario']['puesto'] ?? ''));

if ($rolActual !== 'admin' && $rolActual !== 'operador' && $rolActual !== 'auditor') {
    header('Location: /cine_web/index.php?msg=' . urlencode('No tienes permiso para acceder a Películas.'));
    exit;
}

$pdo = obtenerConexionActual();
$mensaje = $_GET['msg'] ?? '';

$stmt = $pdo->query("SELECT id_pelicula, titulo, genero, clasificacion, director, duracion_min, fecha_estreno, idioma_original, activa
                     FROM peliculas ORDER BY id_pelicula DESC");
$peliculas = $stmt->fetchAll();

// Hora, sala, idioma y formato de las funciones de cada película
$stmt = $pdo->query("SELECT f.id_pelicula, f.fecha_hora_inicio, f.idioma, f.formato, s.numero AS sala
                     FROM funciones f
                     JOIN salas s ON s.id_sala = f.id_sala
                     ORDER BY f.fecha_hora_inicio");
$funcionesPorPelicula = [];
foreach ($stmt->fetchAll() as $f) {
    $funcionesPorPelicula[$f['id_pelicula']][] = $f;
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="bg-white p-6 rounded-xl shadow">
    <div class="flex justify-between items-center mb-4">
        <h1 class="text-xl font-bold">Catálogo de Películas</h1>
        <?php if ($rolActual === 'admin' && puedeEscribir()): ?>
        <a href="crear.php" class="bg-amber-500 hover:bg-amber-600 text-slate-950 font-semibold px-4 py-2 rounded text-sm">
            + Nueva Película
        </a>
        <?php endif; ?>
    </div>

    <?php if ($mensaje): ?>
        <div class="bg-emerald-100 text-emerald-800 p-3 rounded mb-4 text-sm"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="border-b bg-slate-50">
                    <th class="p-2">ID</th>
                    <th class="p-2">Título</th>
                    <th class="p-2">Género</th>
                    <th class="p-2">Clasif.</th>
                    <th class="p-2">Director</th>
                    <th class="p-2">Duración</th>
                    <th class="p-2">Estreno</th>
                    <th class="p-2">Idioma orig.</th>
                    <th class="p-2">Funciones</th>
                    <th class="p-2">Estado</th>
                    <th class="p-2">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($peliculas as $p): ?>
                <?php $funciones = $funcionesPorPelicula[$p['id_pelicula']] ?? []; ?>
                <tr class="border-b">
                    <td class="p-2"><?= $p['id_pelicula'] ?></td>
                    <td class="p-2 font-medium"><?= htmlspecialchars($p['titulo']) ?></td>
                    <td class="p-2"><?= htmlspecialchars($p['genero']) ?></td>
                    <td class="p-2"><?= htmlspecialchars($p['clasificacion']) ?></td>
                    <td class="p-2"><?= htmlspecialchars($p['director'] ?? '-') ?></td>
                    <td class="p-2"><?= $p['duracion_min'] ?> min</td>
                    <td class="p-2"><?= !empty($p['fecha_estreno']) ? htmlspecialchars($p['fecha_estreno']) : '-' ?></td>
                    <td class="p-2"><?= htmlspecialchars($p['idioma_original'] ?? '-') ?></td>
                    <td class="p-2">
                        <?php foreach ($funciones as $f): ?>
                            <?php
                            $extra = array_filter([
                                !empty($f['idioma']) ? $f['idioma'] : null,
                                !empty($f['formato']) ? $f['formato'] : null,
                            ]);
                            $extraTxt = $extra ? ' (' . implode(' · ', $extra) . ')' : '';
                            ?>
                            <?= date('d/m H:i', strtotime($f['fecha_hora_inicio'])) ?> — Sala <?= htmlspecialchars((string) $f['sala']) ?><?= htmlspecialchars($extraTxt) ?><br>
                        <?php endforeach; ?>
                        <?php if (!$funciones): ?>-<?php endif; ?>
                    </td>
                    <td class="p-2"><?= $p['activa'] ? 'Activa' : 'Inactiva' ?></td>
                    <td class="p-2 flex gap-2">
                        <?php if ($rolActual === 'admin' && puedeEscribir()): ?>
                        <a href="editar.php?id=<?= $p['id_pelicula'] ?>" class="text-blue-600 hover:underline">Editar</a>
                        <a href="eliminar.php?id=<?= $p['id_pelicula'] ?>" class="text-rose-600 hover:underline" onclick="return confirm('¿Desactivar esta película?')">Desactivar</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>