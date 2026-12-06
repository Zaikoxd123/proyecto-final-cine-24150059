<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';

$rolActual = $_SESSION['usuario']['rol'] ?? '';

if ($rolActual !== 'admin' && $rolActual !== 'operador') {
    header('Location: /cine_web/index.php?msg=' . urlencode('No tienes permiso para acceder a Taquilla.'));
    exit;
}

$pdo = obtenerConexionActual();
$mensaje = '';
$error = '';

$tiposBoleto = ['Adulto', 'Niño', 'Estudiante', 'Tercera edad'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idFuncion        = (int) ($_POST['id_funcion'] ?? 0);
    $nombreCliente    = trim($_POST['cliente_nombre'] ?? '');
    $apellidosCliente = trim($_POST['cliente_apellidos'] ?? '');
    $idEmpleado       = (int) ($_SESSION['usuario']['id_empleado'] ?? 1);
    $cantidad         = (int) ($_POST['cantidad'] ?? 0);
    $tipoBoleto       = trim($_POST['tipo_boleto'] ?? 'Adulto');
    $metodoPago       = trim($_POST['metodo_pago'] ?? 'Efectivo');
    $asientosElegidos = array_values(array_unique(array_filter(array_map('intval', $_POST['asientos'] ?? []))));

    // Datos de la tarjeta: solo se guardan el titular y los últimos 4 dígitos
    $titular       = null;
    $ultimos4      = null;
    $errorTarjeta  = '';

    if ($metodoPago === 'Tarjeta') {
        $titular = trim($_POST['tarjeta_titular'] ?? '');
        $numero  = preg_replace('/\D/', '', $_POST['tarjeta_numero'] ?? '');
        $vence   = trim($_POST['tarjeta_vence'] ?? '');
        $cvv     = trim($_POST['tarjeta_cvv'] ?? '');

        if ($titular === '' || mb_strlen($titular) > 100) {
            $errorTarjeta = 'Escribe el nombre del titular de la tarjeta.';
        } elseif (strlen($numero) < 13 || strlen($numero) > 19) {
            $errorTarjeta = 'El número de tarjeta debe tener entre 13 y 19 dígitos.';
        } elseif (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $vence, $m)) {
            $errorTarjeta = 'La vigencia debe tener el formato MM/AA.';
        } elseif (2000 + (int) $m[2] < (int) date('Y') || (2000 + (int) $m[2] === (int) date('Y') && (int) $m[1] < (int) date('n'))) {
            $errorTarjeta = 'La tarjeta está vencida.';
        } elseif (!preg_match('/^\d{3,4}$/', $cvv)) {
            $errorTarjeta = 'El CVV debe tener 3 o 4 dígitos.';
        } else {
            $ultimos4 = substr($numero, -4);
        }
    }

    if ($idFuncion <= 0 || $cantidad <= 0) {
        $error = 'Selecciona una función y una cantidad mayor a 0.';
    } elseif (!in_array($tipoBoleto, $tiposBoleto, true)) {
        $error = 'Tipo de boleto no válido.';
    } elseif (!in_array($metodoPago, ['Efectivo', 'Tarjeta'], true)) {
        $error = 'Método de pago no válido.';
    } elseif (($nombreCliente === '') !== ($apellidosCliente === '')) {
        $error = 'Escribe el nombre y los apellidos del cliente, o deja ambos vacíos.';
    } elseif ($errorTarjeta !== '') {
        $error = $errorTarjeta;
    } else {
        try {
            $stmtFunc = $pdo->prepare("SELECT id_funcion, id_sala, precio_base FROM funciones WHERE id_funcion = :id_funcion");
            $stmtFunc->execute(['id_funcion' => $idFuncion]);
            $func = $stmtFunc->fetch();

            if (!$func) {
                $error = 'La función seleccionada no existe.';
            } else {
                // Todos los asientos libres de la sala para esa función
                $stmtTodosLibres = $pdo->prepare(
                    "SELECT a.id_asiento, a.fila, a.numero, a.tipo
                     FROM asientos a
                     LEFT JOIN boletos b ON b.id_asiento = a.id_asiento AND b.id_funcion = :id_funcion
                     WHERE a.id_sala = :id_sala AND b.id_boleto IS NULL
                     ORDER BY a.fila, a.numero"
                );
                $stmtTodosLibres->execute([
                    'id_funcion' => $idFuncion,
                    'id_sala'    => $func['id_sala'],
                ]);
                $todosLibres = $stmtTodosLibres->fetchAll();

                $libresMap = [];
                foreach ($todosLibres as $rowAsiento) {
                    $libresMap[(int) $rowAsiento['id_asiento']] = $rowAsiento;
                }

                $libres = [];
                if (!empty($asientosElegidos)) {
                    if (count($asientosElegidos) !== $cantidad) {
                        $error = 'Seleccionaste ' . count($asientosElegidos) . ' asiento(s), pero indicaste cantidad de ' . $cantidad . ' boleto(s).';
                    } else {
                        foreach ($asientosElegidos as $idAsientoSel) {
                            if (!isset($libresMap[$idAsientoSel])) {
                                $error = 'Uno de los asientos seleccionados ya no está disponible.';
                                break;
                            }
                            $libres[] = $libresMap[$idAsientoSel];
                        }
                    }
                } else {
                    if (count($todosLibres) < $cantidad) {
                        $error = 'No hay suficientes asientos. Disponibles en esta función: ' . count($todosLibres) . '.';
                    } else {
                        $libres = array_slice($todosLibres, 0, $cantidad);
                    }
                }

                if ($error === '') {
                    $precioUnitario = (float) $func['precio_base'];
                    $total = $precioUnitario * $cantidad;

                    $pdo->beginTransaction();

                    // Cliente: si ya existe con ese nombre y apellidos se reutiliza, si no se registra
                    $idCliente = null;
                    if ($nombreCliente !== '') {
                        $stmtCli = $pdo->prepare("SELECT id_cliente FROM clientes WHERE nombre = :nombre AND apellidos = :apellidos LIMIT 1");
                        $stmtCli->execute(['nombre' => $nombreCliente, 'apellidos' => $apellidosCliente]);
                        $idCliente = $stmtCli->fetchColumn();

                        if (!$idCliente) {
                            $stmtNuevo = $pdo->prepare("INSERT INTO clientes (nombre, apellidos) VALUES (:nombre, :apellidos)");
                            $stmtNuevo->execute(['nombre' => $nombreCliente, 'apellidos' => $apellidosCliente]);
                            $idCliente = (int) $pdo->lastInsertId();
                        }
                    }

                    $stmtVenta = $pdo->prepare(
                        "INSERT INTO ventas (id_cliente, id_empleado, metodo_pago, canal, tarjeta_titular, tarjeta_ultimos4, total)
                         VALUES (:cli, :emp, :pago, 'Taquilla', :titular, :ultimos4, :total)"
                    );
                    $stmtVenta->execute([
                        'cli'      => $idCliente ?: null,
                        'emp'      => $idEmpleado,
                        'pago'     => $metodoPago,
                        'titular'  => $titular,
                        'ultimos4' => $ultimos4,
                        'total'    => $total,
                    ]);
                    $idVenta = (int) $pdo->lastInsertId();

                    $stmtBoleto = $pdo->prepare(
                        "INSERT INTO boletos (id_venta, id_funcion, id_asiento, tipo_boleto, precio)
                         VALUES (:venta, :func, :asiento, :tipo_boleto, :precio)"
                    );
                    $asientos = [];
                    foreach ($libres as $a) {
                        $stmtBoleto->execute([
                            'venta'       => $idVenta,
                            'func'        => $idFuncion,
                            'asiento'     => $a['id_asiento'],
                            'tipo_boleto' => $tipoBoleto,
                            'precio'      => $precioUnitario,
                        ]);
                        $tipoTxt = !empty($a['tipo']) ? ' (' . $a['tipo'] . ')' : '';
                        $asientos[] = $a['fila'] . $a['numero'] . $tipoTxt;
                    }

                    $pdo->commit();
                    $mensaje = "Venta #{$idVenta} ({$tipoBoleto}) registrada. Asientos: " . implode(', ', $asientos) . ". Total: $" . number_format($total, 2);
                    if ($ultimos4 !== null) {
                        $mensaje .= ". Pago con tarjeta terminación {$ultimos4}";
                    }
                    $_POST = [];
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e->getCode() === '23000') {
                $error = 'Esos asientos se acaban de vender. Intenta de nuevo.';
            } else {
                $error = 'Error al registrar boletos: ' . $e->getMessage();
            }
        }
    }
}

$sqlFunciones = "SELECT f.id_funcion, f.id_sala, p.titulo, s.numero AS sala, f.fecha_hora_inicio, f.precio_base,
                        (SELECT COUNT(*) FROM asientos a WHERE a.id_sala = f.id_sala)
                      - (SELECT COUNT(*) FROM boletos b WHERE b.id_funcion = f.id_funcion) AS disponibles
                 FROM funciones f
                 JOIN peliculas p ON f.id_pelicula = p.id_pelicula
                 JOIN salas s ON f.id_sala = s.id_sala
                 WHERE p.activa = 1
                 ORDER BY f.fecha_hora_inicio";
$funciones = $pdo->query($sqlFunciones)->fetchAll();

// Mapa de asientos libres por función para permitir selección manual si se desea
$asientosPorFuncion = [];
foreach ($funciones as $f) {
    $stmtAs = $pdo->prepare(
        "SELECT a.id_asiento, a.fila, a.numero, a.tipo
         FROM asientos a
         LEFT JOIN boletos b ON b.id_asiento = a.id_asiento AND b.id_funcion = :id_funcion
         WHERE a.id_sala = :id_sala AND b.id_boleto IS NULL
         ORDER BY a.fila, a.numero"
    );
    $stmtAs->execute([
        'id_funcion' => $f['id_funcion'],
        'id_sala'    => $f['id_sala'],
    ]);
    $asientosPorFuncion[(int) $f['id_funcion']] = $stmtAs->fetchAll();
}

$ventas = $pdo->query(
    "SELECT v.id_venta, v.metodo_pago, v.tarjeta_titular, v.tarjeta_ultimos4, v.fecha_hora, v.total, c.nombre, c.apellidos,
            (SELECT COUNT(*) FROM boletos b WHERE b.id_venta = v.id_venta) AS boletos
     FROM ventas v
     LEFT JOIN clientes c ON c.id_cliente = v.id_cliente
     WHERE v.canal = 'Taquilla'
     ORDER BY v.id_venta DESC
     LIMIT 10"
)->fetchAll();

$metodoSel      = $_POST['metodo_pago'] ?? 'Efectivo';
$tipoBoletoSel  = $_POST['tipo_boleto'] ?? 'Adulto';
$funcionSel     = (int) ($_POST['id_funcion'] ?? ($funciones[0]['id_funcion'] ?? 0));
$elegidosPrevio = array_map('intval', $_POST['asientos'] ?? []);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">

<div class="bg-white p-6 rounded-xl shadow">
    <h1 class="text-xl font-bold mb-4">Taquilla - Venta de Boletos</h1>

    <?php if ($mensaje): ?>
        <div class="bg-emerald-100 text-emerald-800 p-3 rounded mb-4 text-sm"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="bg-rose-100 text-rose-700 p-3 rounded mb-4 text-sm"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="space-y-4">
        <div>
            <label class="block text-sm font-medium mb-1">Función *</label>
            <select name="id_funcion" id="id_funcion" class="w-full border rounded p-2 bg-white" required>
                <option value="">-- Selecciona una función --</option>
                <?php foreach ($funciones as $f): ?>
                    <option value="<?= $f['id_funcion'] ?>" <?= (string) ($_POST['id_funcion'] ?? '') === (string) $f['id_funcion'] ? 'selected' : '' ?> <?= $f['disponibles'] <= 0 ? 'disabled' : '' ?>>
                        <?= htmlspecialchars($f['titulo']) ?>
                        | Sala <?= htmlspecialchars((string) $f['sala']) ?>
                        | <?= date('d/m/Y H:i', strtotime($f['fecha_hora_inicio'])) ?>
                        | $<?= number_format((float) $f['precio_base'], 2) ?>
                        | <?= $f['disponibles'] > 0 ? $f['disponibles'] . ' disponibles' : 'Agotada' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Cliente (opcional)</label>
            <div class="flex gap-4">
                <input type="text" name="cliente_nombre" maxlength="100" placeholder="Nombre(s)"
                       value="<?= htmlspecialchars($_POST['cliente_nombre'] ?? '') ?>" class="flex-1 w-full border rounded p-2">
                <input type="text" name="cliente_apellidos" maxlength="100" placeholder="Apellidos"
                       value="<?= htmlspecialchars($_POST['cliente_apellidos'] ?? '') ?>" class="flex-1 w-full border rounded p-2">
            </div>
            <p class="text-xs text-slate-500 mt-1">Si lo dejas vacío, la venta se registra como público general.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Cantidad de boletos *</label>
                <input type="number" name="cantidad" id="cantidad_boletos" min="1" value="<?= htmlspecialchars((string) ($_POST['cantidad'] ?? '1')) ?>" class="w-full border rounded p-2" required>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Tipo de boleto *</label>
                <select name="tipo_boleto" class="w-full border rounded p-2 bg-white">
                    <?php foreach ($tiposBoleto as $tb): ?>
                        <option value="<?= htmlspecialchars($tb) ?>" <?= $tipoBoletoSel === $tb ? 'selected' : '' ?>>
                            <?= htmlspecialchars($tb) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Asientos disponibles (opcional)</label>
            <div id="contenedor_asientos" class="flex flex-wrap gap-2 p-2 border rounded bg-slate-50"></div>
            <p class="text-xs text-slate-500 mt-1">Si no eliges asientos, se asignan automáticamente los primeros disponibles en orden.</p>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Método de pago *</label>
            <select name="metodo_pago" id="metodo_pago" class="w-full border rounded p-2 bg-white">
                <option value="Efectivo" <?= $metodoSel === 'Efectivo' ? 'selected' : '' ?>>Efectivo</option>
                <option value="Tarjeta" <?= $metodoSel === 'Tarjeta' ? 'selected' : '' ?>>Tarjeta</option>
            </select>
        </div>

        <div id="datos_tarjeta" class="space-y-4" style="display: <?= $metodoSel === 'Tarjeta' ? 'block' : 'none' ?>;">
            <div>
                <label class="block text-sm font-medium mb-1">Titular de la tarjeta *</label>
                <input type="text" name="tarjeta_titular" maxlength="100" autocomplete="off"
                       value="<?= htmlspecialchars($_POST['tarjeta_titular'] ?? '') ?>" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Número de tarjeta *</label>
                <input type="text" name="tarjeta_numero" maxlength="23" inputmode="numeric" autocomplete="off"
                       placeholder="0000 0000 0000 0000" class="w-full border rounded p-2">
            </div>
            <div class="flex gap-4">
                <div class="flex-1">
                    <label class="block text-sm font-medium mb-1">Vigencia (MM/AA) *</label>
                    <input type="text" name="tarjeta_vence" maxlength="5" autocomplete="off" placeholder="MM/AA"
                           value="<?= htmlspecialchars($_POST['tarjeta_vence'] ?? '') ?>" class="w-full border rounded p-2">
                </div>
                <div class="flex-1">
                    <label class="block text-sm font-medium mb-1">CVV *</label>
                    <input type="password" name="tarjeta_cvv" maxlength="4" inputmode="numeric" autocomplete="off"
                           class="w-full border rounded p-2">
                </div>
            </div>
            <p class="text-xs text-slate-500">Por seguridad, en el sistema solo se guardan el titular y los últimos 4 dígitos de la tarjeta.</p>
        </div>

        <button type="submit" class="w-full bg-amber-500 hover:bg-amber-600 text-slate-950 font-semibold py-2 rounded">
            Comprar Boletos
        </button>
    </form>
</div>

<div class="bg-white p-6 rounded-xl shadow">
    <h2 class="text-lg font-bold mb-4">Últimas 10 Ventas de Taquilla</h2>

    <?php if (!$ventas): ?>
        <p class="text-sm text-slate-500">Aún no hay ventas de taquilla.</p>
    <?php else: ?>
    <table class="w-full text-left text-sm">
        <thead>
            <tr class="border-b bg-slate-50">
                <th class="p-2">ID</th>
                <th class="p-2">Cliente</th>
                <th class="p-2">Boletos</th>
                <th class="p-2">Pago</th>
                <th class="p-2">Fecha</th>
                <th class="p-2">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($ventas as $v): ?>
            <tr class="border-b">
                <td class="p-2"><?= $v['id_venta'] ?></td>
                <td class="p-2"><?= $v['nombre'] !== null ? htmlspecialchars($v['nombre'] . ' ' . $v['apellidos']) : 'Público general' ?></td>
                <td class="p-2"><?= $v['boletos'] ?></td>
                <td class="p-2">
                    <?= htmlspecialchars($v['metodo_pago']) ?>
                    <?php if ($v['metodo_pago'] === 'Tarjeta' && !empty($v['tarjeta_ultimos4'])): ?>
                        <span class="text-xs text-slate-500">(•••• <?= htmlspecialchars($v['tarjeta_ultimos4']) ?><?= !empty($v['tarjeta_titular']) ? ' - ' . htmlspecialchars($v['tarjeta_titular']) : '' ?>)</span>
                    <?php endif; ?>
                </td>
                <td class="p-2 text-xs text-slate-500"><?= !empty($v['fecha_hora']) ? date('d/m H:i', strtotime($v['fecha_hora'])) : '-' ?></td>
                <td class="p-2">$<?= number_format((float) $v['total'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

</div>

<script>
    (function () {
        var metodo = document.getElementById('metodo_pago');
        var datos = document.getElementById('datos_tarjeta');
        function actualizar() {
            var tarjeta = metodo.value === 'Tarjeta';
            datos.style.display = tarjeta ? 'block' : 'none';
            datos.querySelectorAll('input').forEach(function (campo) {
                campo.required = tarjeta;
            });
        }
        metodo.addEventListener('change', actualizar);
        actualizar();

        var asientosPorFuncion = <?= json_encode($asientosPorFuncion, JSON_UNESCAPED_UNICODE) ?>;
        var selectFuncion = document.getElementById('id_funcion');
        var contenedor = document.getElementById('contenedor_asientos');
        var elegidosPrevio = <?= json_encode($elegidosPrevio) ?>;

        function renderAsientos() {
            var idFunc = parseInt(selectFuncion.value || '0', 10);
            var lista = asientosPorFuncion[idFunc] || [];
            contenedor.innerHTML = '';

            if (!idFunc) {
                contenedor.innerHTML = '<span class="text-xs text-slate-500">Selecciona una función para ver asientos libres.</span>';
                return;
            }
            if (lista.length === 0) {
                contenedor.innerHTML = '<span class="text-xs text-rose-600">No hay asientos libres para esta función.</span>';
                return;
            }

            lista.forEach(function (a) {
                var idA = parseInt(a.id_asiento, 10);
                var checked = elegidosPrevio.indexOf(idA) !== -1 ? 'checked' : '';
                var etiqueta = document.createElement('label');
                etiqueta.className = 'inline-flex items-center gap-1 text-xs border bg-white px-2 py-1 rounded';
                var tipoExtra = a.tipo ? ' (' + a.tipo + ')' : '';
                etiqueta.innerHTML = '<input type="checkbox" name="asientos[]" value="' + idA + '" ' + checked + '> ' +
                    a.fila + a.numero + tipoExtra;
                contenedor.appendChild(etiqueta);
            });
            elegidosPrevio = [];
        }

        selectFuncion.addEventListener('change', renderAsientos);
        renderAsientos();
    })();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>