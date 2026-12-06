<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';

$error = '';
$pdoLogin = conectarSegunRol('app_login');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario  = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdoLogin->prepare("SELECT id_empleado, nombre, apellidos, puesto, contrasena FROM empleados WHERE usuario = :usuario AND activo = 1");
    $stmt->execute(['usuario' => $usuario]);
    $emp = $stmt->fetch();

    if ($emp && password_verify($password, $emp['contrasena'])) {
        $puesto = strtolower(trim($emp['puesto'] ?? ''));

        if ($puesto === 'gerente') {
            $rol = 'admin';
        } elseif ($puesto === 'operador') {
            $rol = 'operador';
        } else {
            $rol = 'auditor';
        }

        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id_empleado' => $emp['id_empleado'],
            'nombre'      => $emp['nombre'] . ' ' . $emp['apellidos'],
            'puesto'      => $emp['puesto'],
            'rol'         => $rol,
        ];

        header('Location: /cine_web/index.php');
        exit;
    } else {
        $error = 'Usuario o contraseña incorrectos.';
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="max-w-md mx-auto mt-10 bg-white p-6 rounded-xl shadow">
    <img src="/cine_web/assets/img/logo.png" alt="Logo del cine" class="mx-auto mb-4" style="height:80px; width:auto;">
    <h1 class="text-xl font-bold mb-2">Iniciar Sesión</h1>
    <p class="text-sm text-slate-500 mb-4">Ingresa tu usuario y contraseña.</p>

    <?php if ($error): ?>
        <div class="bg-rose-100 text-rose-700 p-3 rounded mb-4 text-sm"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="space-y-4">
        <div>
            <label class="block text-sm font-medium mb-1">Usuario</label>
            <input type="text" name="usuario" class="w-full border rounded p-2" required autofocus>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Contraseña</label>
            <input type="password" name="password" class="w-full border rounded p-2" required>
        </div>
        <button type="submit" class="w-full bg-slate-900 text-white py-2 rounded font-medium">
            Entrar
        </button>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>