<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';

$rolActual    = $_SESSION['usuario']['rol'] ?? '';
$puestoActual = strtolower(trim($_SESSION['usuario']['puesto'] ?? ''));

if ($rolActual !== 'admin' && $rolActual !== 'operador') {
    header('Location: /cine_web/index.php?msg=' . urlencode('No tienes permiso para acceder a Dulcería.'));
    exit;
}

$pdo = obtenerConexionActual();
$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requiereEscritura();
    $accion = $_POST['accion'] ?? 'venta';

    if ($accion === 'crear_producto') {
        if ($rolActual !== 'admin') {
            $error = 'Solo el administrador puede agregar productos de dulcería.';
        } else {
            $nombreProd = trim($_POST['prod_nombre'] ?? '');
            $catProd    = trim($_POST['prod_categoria'] ?? '');
            $precioProd = (float) ($_POST['prod_precio'] ?? -1);
            $stockProd  = (int) ($_POST['prod_stock'] ?? -1);

            if ($nombreProd === '' || $catProd === '' || $precioProd < 0 || $stockProd < 0) {
                $error = 'Completa nombre, categoría, precio (>= 0) y stock (>= 0) del producto.';
            } else {
                try {
                    $stmtIns = $pdo->prepare(
                        "INSERT INTO productos (nombre, categoria, precio, stock, activo)
                         VALUES (:nombre, :categoria, :precio, :stock, 1)"
                    );
                    $stmtIns->execute([
                        'nombre'    => $nombreProd,
                        'categoria' => $catProd,
                        'precio'    => $precioProd,
                        'stock'     => $stockProd,
                    ]);
                    $mensaje = "Producto «{$nombreProd}» registrado en dulcería.";
                } catch (PDOException $e) {
                    $error = $e->errorInfo[2] ?? 'No se pudo registrar el producto.';
                }
            }
        }
    } elseif ($accion === 'actualizar_producto') {
        if ($rolActual !== 'admin') {
            $error = 'Solo el administrador puede modificar precios o stock.';
        } else {
            $idProdAjuste = (int) ($_POST['id_producto_ajuste'] ?? 0);
            $nuevoPrecio  = (float) ($_POST['nuevo_precio'] ?? -1);
            $agregarStock = (int) ($_POST['agregar_stock'] ?? 0);

            if ($idProdAjuste <= 0 || $nuevoPrecio < 0) {
                $error = 'Selecciona un producto válido e indica un precio mayor o igual a 0.';
            } else {
                try {
                    $stmtAct = $pdo->prepare(
                        "UPDATE productos
                         SET precio = :precio, stock = stock + :mas_stock
                         WHERE id_producto = :id"
                    );
                    $stmtAct->execute([
                        'precio'    => $nuevoPrecio,
                        'mas_stock' => $agregarStock,
                        'id'        => $idProdAjuste,
                    ]);
                    $mensaje = "Producto actualizado (el cambio queda registrado en auditoría si varió precio o stock).";
                } catch (PDOException $e) {
                    $error = $e->errorInfo[2] ?? 'No se pudo actualizar el producto.';
                }
            }
        }
    } else {
        $nombreCliente    = trim($_POST['cliente_nombre'] ?? '');
        $apellidosCliente = trim($_POST['cliente_apellidos'] ?? '');
        $idEmpleado       = (int) ($_SESSION['usuario']['id_empleado'] ?? 1);
        $metodoPago       = trim($_POST['metodo_pago'] ?? 'Efectivo');

        $idsProdPost  = $_POST['id_producto'] ?? [];
        $cantsPost    = $_POST['cantidad'] ?? [];
        if (!is_array($idsProdPost)) {
            $idsProdPost = [$idsProdPost];
        }
        if (!is_array($cantsPost)) {
            $cantsPost = [$cantsPost];
        }

        $lineas = [];
        $maxLen = max(count($idsProdPost), count($cantsPost));
        for ($i = 0; $i < $maxLen; $i++) {
            $pId = (int) ($idsProdPost[$i] ?? 0);
            $cnt = (int) ($cantsPost[$i] ?? 0);
            if ($pId > 0 || $cnt > 0) {
                $lineas[] = ['id_producto' => $pId, 'cantidad' => $cnt];
            }
        }

        // Datos de la tarjeta: solo se guardan el titular y los últimos 4 dígitos
        $titular      = null;
        $ultimos4     = null;
        $errorTarjeta = '';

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

        $lineasValidas = true;
        if (empty($lineas)) {
            $error = 'Agrega al menos un producto y una cantidad mayor a 0.';
            $lineasValidas = false;
        } else {
            foreach ($lineas as $ln) {
                if ($ln['id_producto'] <= 0 || $ln['cantidad'] <= 0) {
                    $error = 'Cada producto seleccionado debe tener una cantidad mayor a 0.';
                    $lineasValidas = false;
                    break;
                }
            }
        }

        if ($lineasValidas) {
            if (!in_array($metodoPago, ['Efectivo', 'Tarjeta'], true)) {
                $error = 'Método de pago no válido.';
            } elseif (($nombreCliente === '') !== ($apellidosCliente === '')) {
                $error = 'Escribe el nombre y los apellidos del cliente, o deja ambos vacíos.';
            } elseif ($errorTarjeta !== '') {
                $error = $errorTarjeta;
            } else {
                try {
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

                    $idVentaPrincipal = null;
                    $totalAcumulado   = 0.0;

                    foreach ($lineas as $idx => $ln) {
                        if ($idx === 0) {
                            $stmt = $pdo->prepare(
                                "CALL sp_registrar_venta_dulceria(:cli, :emp, :pago, :titular, :ultimos4, :prod, :cant, @id_venta, @total_venta)"
                            );
                            $stmt->execute([
                                'cli'      => $idCliente ?: null,
                                'emp'      => $idEmpleado,
                                'pago'     => $metodoPago,
                                'titular'  => $titular,
                                'ultimos4' => $ultimos4,
                                'prod'     => $ln['id_producto'],
                                'cant'     => $ln['cantidad'],
                            ]);
                            $res = $pdo->query("SELECT @id_venta AS id_venta, @total_venta AS total_venta")->fetch();
                            $idVentaPrincipal = (int) ($res['id_venta'] ?? 0);
                            $totalAcumulado  += (float) ($res['total_venta'] ?? 0);
                        } else {
                            // Agrega productos adicionales a la misma venta y actualiza el total
                            $stmtPr = $pdo->prepare("SELECT precio FROM productos WHERE id_producto = :prod AND activo = 1");
                            $stmtPr->execute(['prod' => $ln['id_producto']]);
                            $precioLinea = $stmtPr->fetchColumn();
                            if ($precioLinea === false) {
                                throw new RuntimeException('Producto no encontrado o inactivo.');
                            }
                            $subtotalLinea = (float) $precioLinea * $ln['cantidad'];

                            $stmtDet = $pdo->prepare(
                                "INSERT INTO detalle_venta_producto (id_venta, id_producto, cantidad, precio_unitario)
                                 VALUES (:venta, :prod, :cant, :precio)"
                            );
                            $stmtDet->execute([
                                'venta'  => $idVentaPrincipal,
                                'prod'   => $ln['id_producto'],
                                'cant'   => $ln['cantidad'],
                                'precio' => $precioLinea,
                            ]);

                            $stmtUpdV = $pdo->prepare("UPDATE ventas SET total = total + :sub WHERE id_venta = :venta");
                            $stmtUpdV->execute([
                                'sub'   => $subtotalLinea,
                                'venta' => $idVentaPrincipal,
                            ]);
                            $totalAcumulado += $subtotalLinea;
                        }
                    }

                    $mensaje = "Venta #" . $idVentaPrincipal . " registrada. Total: $" . number_format($totalAcumulado, 2);
                    if ($ultimos4 !== null) {
                        $mensaje .= ". Pago con tarjeta terminación {$ultimos4}";
                    }
                    $_POST = [];
                } catch (Throwable $e) {
                    $msgDb = ($e instanceof PDOException && !empty($e->errorInfo[2])) ? $e->errorInfo[2] : $e->getMessage();
                    $error = $msgDb ?: 'No se pudo registrar la venta.';
                }
            }
        }
    }
}

$productos = $pdo->query("SELECT id_producto, nombre, categoria, precio, stock FROM productos WHERE activo = 1 ORDER BY nombre")->fetchAll();
$ventas    = $pdo->query(
    "SELECT v.id_venta, v.metodo_pago, v.canal, v.fecha_hora, v.total, v.tarjeta_titular, v.tarjeta_ultimos4, c.nombre, c.apellidos
     FROM ventas v
     LEFT JOIN clientes c ON c.id_cliente = v.id_cliente
     ORDER BY v.id_venta DESC
     LIMIT 10"
)->fetchAll();

$metodoSel = $_POST['metodo_pago'] ?? 'Efectivo';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <?php if (puedeEscribir()): ?>
        <div class="bg-white p-6 rounded-xl shadow">
            <h1 class="text-xl font-bold mb-4">Registrar Venta en Dulcería</h1>

            <?php if ($mensaje): ?>
                <div class="bg-emerald-100 text-emerald-800 p-3 rounded mb-4 text-sm"><?= htmlspecialchars($mensaje) ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-rose-100 text-rose-700 p-3 rounded mb-4 text-sm"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <input type="hidden" name="accion" value="venta">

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

                <div id="lista_productos" class="space-y-3">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end linea-producto">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium mb-1">Producto *</label>
                            <select name="id_producto[]" class="w-full border rounded p-2 bg-white" required>
                                <option value="">-- Selecciona --</option>
                                <?php foreach ($productos as $pr): ?>
                                    <option value="<?= $pr['id_producto'] ?>">
                                        <?= htmlspecialchars($pr['nombre']) ?> ($<?= number_format((float) $pr['precio'], 2) ?> | Stock: <?= $pr['stock'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Cantidad *</label>
                            <input type="number" name="cantidad[]" min="1" value="1" class="w-full border rounded p-2" required>
                        </div>
                    </div>
                </div>

                <div class="flex gap-2">
                    <button type="button" id="btn_agregar_producto" class="border px-3 py-1.5 rounded text-xs font-medium hover:bg-slate-50">
                        + Agregar otro producto
                    </button>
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
                    Registrar Venta
                </button>
            </form>
        </div>
        <?php endif; ?>

        <div class="bg-white p-6 rounded-xl shadow">
            <h2 class="text-lg font-bold mb-4">Últimas 10 Ventas</h2>
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b bg-slate-50">
                        <th class="p-2">ID</th>
                        <th class="p-2">Cliente</th>
                        <th class="p-2">Canal</th>
                        <th class="p-2">Pago</th>
                        <th class="p-2">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ventas as $v): ?>
                    <tr class="border-b">
                        <td class="p-2"><?= $v['id_venta'] ?></td>
                        <td class="p-2"><?= $v['nombre'] !== null ? htmlspecialchars($v['nombre'] . ' ' . $v['apellidos']) : 'Público general' ?></td>
                        <td class="p-2"><?= htmlspecialchars($v['canal'] ?? '') ?></td>
                        <td class="p-2">
                            <?= htmlspecialchars($v['metodo_pago']) ?>
                            <?php if ($v['metodo_pago'] === 'Tarjeta' && !empty($v['tarjeta_ultimos4'])): ?>
                                <span class="text-xs text-slate-500">(•••• <?= htmlspecialchars($v['tarjeta_ultimos4']) ?><?= !empty($v['tarjeta_titular']) ? ' - ' . htmlspecialchars($v['tarjeta_titular']) : '' ?>)</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-2">$<?= number_format((float) $v['total'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($rolActual === 'admin'): ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white p-6 rounded-xl shadow">
            <h2 class="text-lg font-bold mb-3">Nuevo Producto de Dulcería</h2>
            <form method="POST" class="space-y-3">
                <input type="hidden" name="accion" value="crear_producto">
                <div>
                    <label class="block text-xs font-medium mb-1">Nombre *</label>
                    <input type="text" name="prod_nombre" maxlength="100" class="w-full border rounded p-2 text-sm" required>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium mb-1">Categoría *</label>
                        <input type="text" name="prod_categoria" maxlength="50" placeholder="Palomitas, Bebidas..." class="w-full border rounded p-2 text-sm" required>
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Precio *</label>
                        <input type="number" name="prod_precio" min="0" step="0.01" class="w-full border rounded p-2 text-sm" required>
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Stock inicial *</label>
                        <input type="number" name="prod_stock" min="0" value="10" class="w-full border rounded p-2 text-sm" required>
                    </div>
                </div>
                <button type="submit" class="bg-slate-900 text-white px-4 py-2 rounded text-sm">Agregar Producto</button>
            </form>
        </div>

        <div class="bg-white p-6 rounded-xl shadow">
            <h2 class="text-lg font-bold mb-3">Ajustar Precio / Reabastecer Stock</h2>
            <form method="POST" class="space-y-3">
                <input type="hidden" name="accion" value="actualizar_producto">
                <div>
                    <label class="block text-xs font-medium mb-1">Producto *</label>
                    <select name="id_producto_ajuste" id="id_producto_ajuste" class="w-full border rounded p-2 text-sm bg-white" required>
                        <option value="">-- Selecciona --</option>
                        <?php foreach ($productos as $pr): ?>
                            <option value="<?= $pr['id_producto'] ?>" data-precio="<?= htmlspecialchars((string) $pr['precio']) ?>">
                                <?= htmlspecialchars($pr['nombre']) ?> (Actual: $<?= number_format((float) $pr['precio'], 2) ?> | Stock: <?= $pr['stock'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium mb-1">Nuevo precio *</label>
                        <input type="number" name="nuevo_precio" id="nuevo_precio" min="0" step="0.01" class="w-full border rounded p-2 text-sm" required>
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Agregar unidades al stock</label>
                        <input type="number" name="agregar_stock" value="0" class="w-full border rounded p-2 text-sm">
                    </div>
                </div>
                <button type="submit" class="bg-slate-900 text-white px-4 py-2 rounded text-sm">Guardar Cambios</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
    (function () {
        var metodo = document.getElementById('metodo_pago');
        var datos = document.getElementById('datos_tarjeta');
        if (metodo && datos) {
            function actualizar() {
                var tarjeta = metodo.value === 'Tarjeta';
                datos.style.display = tarjeta ? 'block' : 'none';
                datos.querySelectorAll('input').forEach(function (campo) {
                    campo.required = tarjeta;
                });
            }
            metodo.addEventListener('change', actualizar);
            actualizar();
        }

        var btnAdd = document.getElementById('btn_agregar_producto');
        var lista = document.getElementById('lista_productos');
        if (btnAdd && lista) {
            btnAdd.addEventListener('click', function () {
                var primera = lista.querySelector('.linea-producto');
                if (!primera) return;
                var clon = primera.cloneNode(true);
                clon.querySelectorAll('select').forEach(function (s) { s.value = ''; });
                clon.querySelectorAll('input[type="number"]').forEach(function (inp) { inp.value = '1'; });
                lista.appendChild(clon);
            });
        }

        var selAjuste = document.getElementById('id_producto_ajuste');
        var inpPrecio = document.getElementById('nuevo_precio');
        if (selAjuste && inpPrecio) {
            selAjuste.addEventListener('change', function () {
                var opt = selAjuste.options[selAjuste.selectedIndex];
                if (opt && opt.dataset.precio !== undefined) {
                    inpPrecio.value = opt.dataset.precio;
                }
            });
        }
    })();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>