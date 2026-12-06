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

$mensaje = '';
$error = '';
$empleadoEditar = null;

if (isset($_GET['editar']) && is_numeric($_GET['editar'])) {
    $idEdit = (int)$_GET['editar'];
    $stmtEdit = $pdo->prepare('
        SELECT id_empleado, nombre, apellidos, puesto, fecha_contratacion, activo, usuario
        FROM empleados
        WHERE id_empleado = :id
    ');
    $stmtEdit->execute([':id' => $idEdit]);
    $empleadoEditar = $stmtEdit->fetch(PDO::FETCH_ASSOC) ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'crear') {
            $nombre = trim((string)($_POST['nombre'] ?? ''));
            $apellidos = trim((string)($_POST['apellidos'] ?? ''));
            $puesto = trim((string)($_POST['puesto'] ?? ''));
            $fechaContratacion = trim((string)($_POST['fecha_contratacion'] ?? date('Y-m-d')));
            $usuario = trim((string)($_POST['usuario'] ?? ''));
            $contrasena = (string)($_POST['contrasena'] ?? '');
            $activo = isset($_POST['activo']) ? 1 : 0;

            if ($nombre === '' || $apellidos === '' || $usuario === '' || $contrasena === '') {
                throw new InvalidArgumentException('Completa nombre, apellidos, usuario y contraseña.');
            }

            $hash = password_hash($contrasena, PASSWORD_DEFAULT);

            $stmtInsert = $pdo->prepare('
                INSERT INTO empleados (nombre, apellidos, puesto, fecha_contratacion, activo, usuario, contrasena)
                VALUES (:nombre, :apellidos, :puesto, :fecha_contratacion, :activo, :usuario, :contrasena)
            ');
            $stmtInsert->execute([
                ':nombre' => $nombre,
                ':apellidos' => $apellidos,
                ':puesto' => $puesto !== '' ? $puesto : null,
                ':fecha_contratacion' => $fechaContratacion !== '' ? $fechaContratacion : null,
                ':activo' => $activo,
                ':usuario' => $usuario,
                ':contrasena' => $hash,
            ]);

            $mensaje = 'Empleado registrado correctamente.';
        } elseif ($accion === 'actualizar') {
            $idEmpleado = (int)($_POST['id_empleado'] ?? 0);
            $nombre = trim((string)($_POST['nombre'] ?? ''));
            $apellidos = trim((string)($_POST['apellidos'] ?? ''));
            $puesto = trim((string)($_POST['puesto'] ?? ''));
            $fechaContratacion = trim((string)($_POST['fecha_contratacion'] ?? ''));
            $usuario = trim((string)($_POST['usuario'] ?? ''));
            $contrasena = (string)($_POST['contrasena'] ?? '');
            $activo = isset($_POST['activo']) ? 1 : 0;

            if ($idEmpleado <= 0 || $nombre === '' || $apellidos === '' || $usuario === '') {
                throw new InvalidArgumentException('Datos incompletos para actualizar el empleado.');
            }

            if ($contrasena !== '') {
                $hash = password_hash($contrasena, PASSWORD_DEFAULT);
                $stmtUpdate = $pdo->prepare('
                    UPDATE empleados
                    SET nombre = :nombre,
                        apellidos = :apellidos,
                        puesto = :puesto,
                        fecha_contratacion = :fecha_contratacion,
                        activo = :activo,
                        usuario = :usuario,
                        contrasena = :contrasena
                    WHERE id_empleado = :id_empleado
                ');
                $stmtUpdate->execute([
                    ':nombre' => $nombre,
                    ':apellidos' => $apellidos,
                    ':puesto' => $puesto !== '' ? $puesto : null,
                    ':fecha_contratacion' => $fechaContratacion !== '' ? $fechaContratacion : null,
                    ':activo' => $activo,
                    ':usuario' => $usuario,
                    ':contrasena' => $hash,
                    ':id_empleado' => $idEmpleado,
                ]);
            } else {
                $stmtUpdate = $pdo->prepare('
                    UPDATE empleados
                    SET nombre = :nombre,
                        apellidos = :apellidos,
                        puesto = :puesto,
                        fecha_contratacion = :fecha_contratacion,
                        activo = :activo,
                        usuario = :usuario
                    WHERE id_empleado = :id_empleado
                ');
                $stmtUpdate->execute([
                    ':nombre' => $nombre,
                    ':apellidos' => $apellidos,
                    ':puesto' => $puesto !== '' ? $puesto : null,
                    ':fecha_contratacion' => $fechaContratacion !== '' ? $fecha_contratacion : null,
                    ':activo' => $activo,
                    ':usuario' => $usuario,
                    ':id_empleado' => $idEmpleado,
                ]);
            }

            $mensaje = 'Empleado actualizado correctamente.';
            $empleadoEditar = null;
        } elseif ($accion === 'toggle_activo') {
            $idEmpleado = (int)($_POST['id_empleado'] ?? 0);
            if ($idEmpleado <= 0) {
                throw new InvalidArgumentException('ID de empleado inválido.');
            }

            $stmtToggle = $pdo->prepare('
                UPDATE empleados
                SET activo = CASE WHEN activo = 1 THEN 0 ELSE 1 END
                WHERE id_empleado = :id_empleado
            ');
            $stmtToggle->execute([':id_empleado' => $idEmpleado]);

            $mensaje = 'Estado activo/inactivo actualizado.';
        }
    } catch (PDOException $e) {
        if (isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1062) {
            $error = 'Ese nombre de usuario ya está registrado. Elige otro.';
        } else {
            $error = 'Error en base de datos: ' . $e->getMessage();
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$empleados = [];
$errorListado = '';
try {
    $stmtList = $pdo->query('
        SELECT id_empleado, nombre, apellidos, puesto, fecha_contratacion, activo, usuario
        FROM empleados
        ORDER BY id_empleado DESC
    ');
    $empleados = $stmtList->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $errorListado = 'Error al consultar empleados: ' . $e->getMessage();
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="space-y-6">
    <div class="flex flex-wrap justify-between items-center gap-4">
        <h1 class="text-2xl font-bold text-slate-900">Gestión de Empleados</h1>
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

    <?php $esEdicion = ($empleadoEditar !== null); ?>
    <section class="bg-white rounded shadow p-6 space-y-4">
        <h2 class="text-lg font-semibold text-slate-900">
            <?= $esEdicion ? 'Editar Empleado #' . (int)$empleadoEditar['id_empleado'] : 'Registrar Nuevo Empleado' ?>
        </h2>

        <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            <input type="hidden" name="accion" value="<?= $esEdicion ? 'actualizar' : 'crear' ?>">
            <?php if ($esEdicion): ?>
                <input type="hidden" name="id_empleado" value="<?= (int)$empleadoEditar['id_empleado'] ?>">
            <?php endif; ?>

            <div>
                <label class="block font-medium mb-1">Nombre</label>
                <input type="text" name="nombre" required maxlength="100"
                       value="<?= htmlspecialchars((string)($empleadoEditar['nombre'] ?? '')) ?>"
                       class="w-full border border-slate-300 rounded px-3 py-2">
            </div>

            <div>
                <label class="block font-medium mb-1">Apellidos</label>
                <input type="text" name="apellidos" required maxlength="100"
                       value="<?= htmlspecialchars((string)($empleadoEditar['apellidos'] ?? '')) ?>"
                       class="w-full border border-slate-300 rounded px-3 py-2">
            </div>

            <div>
                <label class="block font-medium mb-1">Puesto</label>
                <?php $puestoActual = strtolower(trim((string)($empleadoEditar['puesto'] ?? 'operador'))); ?>
                <select name="puesto" class="w-full border border-slate-300 rounded px-3 py-2 bg-white">
                    <?php foreach (['admin', 'operador', 'auditor', 'taquilla', 'dulceria'] as $opPuesto): ?>
                        <option value="<?= $opPuesto ?>" <?= $puestoActual === $opPuesto ? 'selected' : '' ?>>
                            <?= ucfirst($opPuesto) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block font-medium mb-1">Fecha contratación</label>
                <input type="date" name="fecha_contratacion"
                       value="<?= htmlspecialchars((string)($empleadoEditar['fecha_contratacion'] ?? date('Y-m-d'))) ?>"
                       class="w-full border border-slate-300 rounded px-3 py-2">
            </div>

            <div>
                <label class="block font-medium mb-1">Usuario</label>
                <input type="text" name="usuario" required maxlength="30"
                       value="<?= htmlspecialchars((string)($empleadoEditar['usuario'] ?? '')) ?>"
                       class="w-full border border-slate-300 rounded px-3 py-2">
            </div>

            <div>
                <label class="block font-medium mb-1">
                    <?= $esEdicion ? 'Nueva contraseña (opcional)' : 'Contraseña' ?>
                </label>
                <input type="password" name="contrasena" <?= $esEdicion ? '' : 'required' ?>
                       class="w-full border border-slate-300 rounded px-3 py-2">
            </div>

            <div class="flex items-center gap-2 pt-2">
                <?php $checkedActivo = $esEdicion ? ((int)$empleadoEditar['activo'] === 1) : true; ?>
                <input id="emp_activo" type="checkbox" name="activo" value="1" <?= $checkedActivo ? 'checked' : '' ?>>
                <label for="emp_activo" class="font-medium">Empleado activo</label>
            </div>

            <div class="md:col-span-2 flex justify-end items-center gap-2 pt-2">
                <?php if ($esEdicion): ?>
                    <a href="empleados.php" class="bg-slate-200 text-slate-800 px-4 py-2 rounded font-medium">
                        Cancelar
                    </a>
                <?php endif; ?>
                <button type="submit" class="bg-slate-900 hover:bg-slate-800 text-amber-400 px-4 py-2 rounded font-semibold">
                    <?= $esEdicion ? 'Guardar Cambios' : 'Registrar Empleado' ?>
                </button>
            </div>
        </form>
    </section>

    <section class="bg-white rounded shadow p-6 space-y-4">
        <h2 class="text-lg font-semibold text-slate-900">Listado de Empleados</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm border-collapse">
                <thead>
                    <tr class="bg-slate-900 text-white text-left">
                        <th class="p-3">ID</th>
                        <th class="p-3">Nombre completo</th>
                        <th class="p-3">Usuario</th>
                        <th class="p-3">Puesto</th>
                        <th class="p-3">Contratación</th>
                        <th class="p-3">Estado</th>
                        <th class="p-3">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php if (empty($empleados)): ?>
                        <tr>
                            <td colspan="7" class="p-4 text-center text-slate-500">
                                No hay empleados registrados.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($empleados as $emp): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="p-3"><?= (int)$emp['id_empleado'] ?></td>
                                <td class="p-3"><?= htmlspecialchars((string)$emp['nombre'] . ' ' . (string)$emp['apellidos']) ?></td>
                                <td class="p-3"><?= htmlspecialchars((string)$emp['usuario']) ?></td>
                                <td class="p-3"><?= htmlspecialchars((string)($emp['puesto'] ?? '—')) ?></td>
                                <td class="p-3"><?= htmlspecialchars((string)($emp['fecha_contratacion'] ?? '—')) ?></td>
                                <td class="p-3">
                                    <?= (int)$emp['activo'] === 1 ? 'Activo' : 'Inactivo' ?>
                                </td>
                                <td class="p-3 space-x-2 whitespace-nowrap">
                                    <a href="empleados.php?editar=<?= (int)$emp['id_empleado'] ?>"
                                       class="inline-block bg-amber-400 hover:bg-amber-500 text-slate-900 font-semibold px-2.5 py-1 rounded text-xs">
                                        Editar
                                    </a>
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="accion" value="toggle_activo">
                                        <input type="hidden" name="id_empleado" value="<?= (int)$emp['id_empleado'] ?>">
                                        <button type="submit" class="bg-slate-700 hover:bg-slate-800 text-white px-2.5 py-1 rounded text-xs">
                                            <?= (int)$emp['activo'] === 1 ? 'Desactivar' : 'Activar' ?>
                                        </button>
                                    </form>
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