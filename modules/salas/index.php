<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($pdo) && function_exists('obtenerConexionActual')) {
    $pdo = obtenerConexionActual();
}

$usuarioSesion = $_SESSION['usuario'] ?? null;
$rol = strtolower(trim((string)($usuarioSesion['rol'] ?? '')));

if ($rol !== 'admin') {
    header('Location: /cine_web/index.php');
    exit;
}

/**
 * Determina el tipo de asiento según el tipo de sala.
 */
function resolverTipoAsiento(string $tipoSala): string
{
    $normalizado = strtolower(trim($tipoSala));
    if (str_contains($normalizado, 'vip') || str_contains($normalizado, 'reclin')) {
        return 'Reclinable';
    }
    return 'Estandar';
}

/**
 * Genera asientos faltantes para una sala hasta alcanzar la capacidad indicada.
 * Distribuye filas A, B, C... con columnas/números proporcionales.
 */
function generarAsientosParaSala(PDO $pdo, int $idSala, int $capacidad, string $tipoSala): int
{
    if ($idSala <= 0 || $capacidad <= 0) {
        return 0;
    }

    $stmtExistentes = $pdo->prepare('SELECT COUNT(*) FROM asientos WHERE id_sala = :id_sala');
    $stmtExistentes->execute([':id_sala' => $idSala]);
    $actuales = (int)$stmtExistentes->fetchColumn();

    if ($actuales >= $capacidad) {
        return 0;
    }

    $porFila = (int)ceil(sqrt($capacidad));
    if ($porFila < 1) {
        $porFila = 1;
    }

    $stmtMaxPorFila = $pdo->prepare('
        SELECT fila, COALESCE(MAX(numero), 0) AS max_num
        FROM asientos
        WHERE id_sala = :id_sala
        GROUP BY fila
    ');
    $stmtMaxPorFila->execute([':id_sala' => $idSala]);
    $maxPorFila = [];
    foreach ($stmtMaxPorFila->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $maxPorFila[(string)$row['fila']] = (int)$row['max_num'];
    }

    $tipoAsiento = resolverTipoAsiento($tipoSala);

    $stmtInsertAsiento = $pdo->prepare('
        INSERT INTO asientos (id_sala, fila, numero, tipo)
        VALUES (:id_sala, :fila, :numero, :tipo)
    ');

    $insertados = 0;
    $faltantes = $capacidad - $actuales;

    for ($i = 0; $i < $faltantes; $i++) {
        $indiceGlobal = $actuales + $i;
        $indiceFila = intdiv($indiceGlobal, $porFila);

        // Soporta A..Z y AA, AB... si hubiera muchas filas
        $fila = '';
        $nFila = $indiceFila;
        do {
            $fila = chr(65 + ($nFila % 26)) . $fila;
            $nFila = intdiv($nFila, 26) - 1;
        } while ($nFila >= 0);

        $numero = ($maxPorFila[$fila] ?? 0) + 1;
        $maxPorFila[$fila] = $numero;

        $stmtInsertAsiento->execute([
            ':id_sala' => $idSala,
            ':fila'    => $fila,
            ':numero'  => $numero,
            ':tipo'    => $tipoAsiento,
        ]);
        $insertados++;
    }

    return $insertados;
}

$mensaje = '';
$error = '';
$salaEditar = null;

if (isset($_GET['editar']) && is_numeric($_GET['editar'])) {
    $idEdit = (int)$_GET['editar'];
    $stmtEdit = $pdo->prepare('SELECT id_sala, numero, tipo, capacidad FROM salas WHERE id_sala = :id');
    $stmtEdit->execute([':id' => $idEdit]);
    $salaEditar = $stmtEdit->fetch(PDO::FETCH_ASSOC) ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'crear') {
            $numero = (int)($_POST['numero'] ?? 0);
            $tipo = trim((string)($_POST['tipo'] ?? ''));
            $capacidad = (int)($_POST['capacidad'] ?? 0);

            if ($numero <= 0 || $tipo === '' || $capacidad <= 0) {
                throw new InvalidArgumentException('Completa el número de sala, el tipo y una capacidad mayor a 0.');
            }

            $pdo->beginTransaction();

            $stmtInsert = $pdo->prepare('
                INSERT INTO salas (numero, tipo, capacidad)
                VALUES (:numero, :tipo, :capacidad)
            ');
            $stmtInsert->execute([
                ':numero'    => $numero,
                ':tipo'      => $tipo,
                ':capacidad' => $capacidad,
            ]);

            $idNuevaSala = (int)$pdo->lastInsertId();
            $creados = generarAsientosParaSala($pdo, $idNuevaSala, $capacidad, $tipo);

            $pdo->commit();

            $mensaje = "Sala registrada correctamente y se generaron {$creados} asientos automáticamente.";
        } elseif ($accion === 'actualizar') {
            $idSala = (int)($_POST['id_sala'] ?? 0);
            $numero = (int)($_POST['numero'] ?? 0);
            $tipo = trim((string)($_POST['tipo'] ?? ''));
            $capacidad = (int)($_POST['capacidad'] ?? 0);
            $generarSiFaltan = isset($_POST['generar_asientos']);

            if ($idSala <= 0 || $numero <= 0 || $tipo === '' || $capacidad <= 0) {
                throw new InvalidArgumentException('Datos inválidos para actualizar la sala.');
            }

            $pdo->beginTransaction();

            $stmtUpdate = $pdo->prepare('
                UPDATE salas
                SET numero = :numero,
                    tipo = :tipo,
                    capacidad = :capacidad
                WHERE id_sala = :id_sala
            ');
            $stmtUpdate->execute([
                ':numero'    => $numero,
                ':tipo'      => $tipo,
                ':capacidad' => $capacidad,
                ':id_sala'   => $idSala,
            ]);

            $creados = 0;
            if ($generarSiFaltan) {
                $creados = generarAsientosParaSala($pdo, $idSala, $capacidad, $tipo);
            }

            $pdo->commit();

            $mensaje = $creados > 0
                ? "Sala actualizada y se agregaron {$creados} asientos nuevos."
                : 'Sala actualizada correctamente.';
            $salaEditar = null;
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1062) {
            $error = 'Ya existe una sala con ese número o un asiento duplicado en la sala.';
        } else {
            $error = 'Error en base de datos: ' . $e->getMessage();
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
}

$salas = [];
$errorListado = '';

try {
    $sqlSalas = '
        SELECT
            s.id_sala,
            s.numero,
            s.tipo,
            s.capacidad,
            COALESCE(a.total_asientos, 0) AS total_asientos
        FROM salas s
        LEFT JOIN (
            SELECT id_sala, COUNT(*) AS total_asientos
            FROM asientos
            GROUP BY id_sala
        ) a ON a.id_sala = s.id_sala
        ORDER BY s.numero ASC
    ';
    $stmtList = $pdo->query($sqlSalas);
    $salas = $stmtList->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $errorListado = 'Error al consultar salas y asientos: ' . $e->getMessage();
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="space-y-6">
    <div class="flex flex-wrap justify-between items-center gap-4">
        <h1 class="text-2xl font-bold text-slate-900">Gestión de Salas</h1>
        <span class="text-sm bg-slate-200 text-slate-800 px-3 py-1 rounded">
            Rol: <strong><?= htmlspecialchars($rol) ?></strong>
        </span>
    </div>

    <?php if ($mensaje !== ''): ?>
        <div class="bg-emerald-100 border border-emerald-300 text-emerald-900 px-4 py-3 rounded text-sm">
            <?= htmlspecialchars($mensaje) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="bg-rose-100 border border-rose-300 text-rose-900 px-4 py-3 rounded text-sm">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($errorListado !== ''): ?>
        <div class="bg-rose-100 border border-rose-300 text-rose-900 px-4 py-3 rounded text-sm">
            <?= htmlspecialchars($errorListado) ?>
        </div>
    <?php endif; ?>

    <?php $esEdicion = ($salaEditar !== null); ?>
    <section class="bg-white rounded shadow p-6 space-y-4">
        <h2 class="text-lg font-semibold text-slate-900">
            <?= $esEdicion ? 'Editar Sala #' . (int)$salaEditar['numero'] : 'Agregar Nueva Sala' ?>
        </h2>

        <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm items-end">
            <input type="hidden" name="accion" value="<?= $esEdicion ? 'actualizar' : 'crear' ?>">
            <?php if ($esEdicion): ?>
                <input type="hidden" name="id_sala" value="<?= (int)$salaEditar['id_sala'] ?>">
            <?php endif; ?>

            <div>
                <label class="block font-medium mb-1">Número de sala</label>
                <input type="number" name="numero" required min="1"
                       value="<?= htmlspecialchars((string)($salaEditar['numero'] ?? '')) ?>"
                       class="w-full border border-slate-300 rounded px-3 py-2">
            </div>

            <div>
                <label class="block font-medium mb-1">Tipo de sala</label>
                <?php $tipoActual = (string)($salaEditar['tipo'] ?? 'Tradicional'); ?>
                <input type="text" name="tipo" required maxlength="30" list="tipos_sala"
                       value="<?= htmlspecialchars($tipoActual) ?>"
                       class="w-full border border-slate-300 rounded px-3 py-2">
                <datalist id="tipos_sala">
                    <option value="Tradicional">
                    <option value="VIP">
                    <option value="Reclinable">
                    <option value="IMAX">
                    <option value="4DX">
                </datalist>
            </div>

            <div>
                <label class="block font-medium mb-1">Capacidad (asientos)</label>
                <input type="number" name="capacidad" required min="1" max="1000"
                       value="<?= htmlspecialchars((string)($salaEditar['capacidad'] ?? 5)) ?>"
                       class="w-full border border-slate-300 rounded px-3 py-2">
            </div>

            <div class="md:col-span-3 flex flex-wrap justify-between items-center gap-3 pt-2">
                <?php if ($esEdicion): ?>
                    <label class="inline-flex items-center gap-2 font-medium cursor-pointer">
                        <input type="checkbox" name="generar_asientos" value="1" checked>
                        <span>Generar asientos faltantes si la capacidad es mayor a los registrados</span>
                    </label>
                <?php else: ?>
                    <span class="text-xs text-slate-500">
                        Se crearán automáticamente los asientos (filas A, B, C... y números) en la tabla <code>asientos</code>.
                    </span>
                <?php endif; ?>

                <div class="flex items-center gap-2 ml-auto">
                    <?php if ($esEdicion): ?>
                        <a href="index.php" class="bg-slate-200 text-slate-800 px-4 py-2 rounded font-medium">
                            Cancelar
                        </a>
                    <?php endif; ?>
                    <button type="submit" class="bg-slate-900 hover:bg-slate-800 text-amber-400 px-4 py-2 rounded font-semibold">
                        <?= $esEdicion ? 'Actualizar Sala' : 'Agregar Sala' ?>
                    </button>
                </div>
            </div>
        </form>
    </section>

    <section class="bg-white rounded shadow p-6 space-y-4">
        <h2 class="text-lg font-semibold text-slate-900">Salas Registradas y Asientos</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm border-collapse">
                <thead>
                    <tr class="bg-slate-900 text-white text-left">
                        <th class="p-3">ID</th>
                        <th class="p-3">Sala</th>
                        <th class="p-3">Tipo</th>
                        <th class="p-3">Capacidad</th>
                        <th class="p-3">Asientos en BD</th>
                        <th class="p-3">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php if (empty($salas)): ?>
                        <tr>
                            <td colspan="6" class="p-4 text-center text-slate-500">
                                No hay salas registradas.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($salas as $sala): ?>
                            <?php
                                $cap = (int)$sala['capacidad'];
                                $totalAsientos = (int)$sala['total_asientos'];
                            ?>
                            <tr class="hover:bg-slate-50">
                                <td class="p-3"><?= (int)$sala['id_sala'] ?></td>
                                <td class="p-3 font-medium">Sala <?= (int)$sala['numero'] ?></td>
                                <td class="p-3"><?= htmlspecialchars((string)$sala['tipo']) ?></td>
                                <td class="p-3"><?= $cap ?></td>
                                <td class="p-3">
                                    <span class="font-semibold <?= $totalAsientos >= $cap ? 'text-emerald-700' : 'text-amber-600' ?>">
                                        <?= $totalAsientos ?> / <?= $cap ?>
                                    </span>
                                </td>
                                <td class="p-3 whitespace-nowrap">
                                    <a href="index.php?editar=<?= (int)$sala['id_sala'] ?>"
                                       class="inline-block bg-amber-400 hover:bg-amber-500 text-slate-900 font-semibold px-2.5 py-1 rounded text-xs">
                                        Editar
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>