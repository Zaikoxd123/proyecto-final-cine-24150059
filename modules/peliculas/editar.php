<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';

if (($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: index.php?msg=' . urlencode('Solo el administrador puede modificar películas.'));
    exit;
}

requiereEscritura();

$pdo = obtenerConexionActual();
$id = (int) ($_GET['id'] ?? 0);
$error = '';

$stmt = $pdo->prepare("SELECT * FROM peliculas WHERE id_pelicula = :id");
$stmt->execute(['id' => $id]);
$pelicula = $stmt->fetch();

if (!$pelicula) {
    header('Location: index.php?msg=' . urlencode('Película no encontrada.'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo         = trim($_POST['titulo'] ?? '');
    $genero         = trim($_POST['genero'] ?? '');
    $clasificacion  = trim($_POST['clasificacion'] ?? '');
    $duracionMin    = (int) ($_POST['duracion_min'] ?? 0);
    $director       = trim($_POST['director'] ?? '');
    $fechaEstreno   = trim($_POST['fecha_estreno'] ?? '');
    $idiomaOriginal = trim($_POST['idioma_original'] ?? '');
    $sinopsis       = trim($_POST['sinopsis'] ?? '');
    $activa         = isset($_POST['activa']) ? 1 : 0;

    $fechaEstrenoValida = null;
    if ($fechaEstreno !== '') {
        $dtEstreno = DateTime::createFromFormat('Y-m-d', $fechaEstreno);
        if (!$dtEstreno || $dtEstreno->format('Y-m-d') !== $fechaEstreno) {
            $error = 'La fecha de estreno no tiene un formato válido.';
        } else {
            $fechaEstrenoValida = $dtEstreno->format('Y-m-d');
        }
    }

    if ($error === '' && ($titulo === '' || $genero === '' || $clasificacion === '' || $duracionMin <= 0)) {
        $error = 'Revisa los datos ingresados.';
    }

    if ($error !== '') {
        $pelicula = array_merge($pelicula, $_POST, ['activa' => $activa]);
    } else {
        try {
            $sql = "UPDATE peliculas
                    SET titulo = :titulo, sinopsis = :sinopsis, genero = :genero, clasificacion = :clasificacion,
                        director = :director, duracion_min = :duracion_min, fecha_estreno = :fecha_estreno,
                        idioma_original = :idioma_original, activa = :activa
                    WHERE id_pelicula = :id";
            $stmtUpd = $pdo->prepare($sql);
            $stmtUpd->execute([
                'titulo'          => $titulo,
                'sinopsis'        => $sinopsis !== '' ? $sinopsis : null,
                'genero'          => $genero,
                'clasificacion'   => $clasificacion,
                'director'        => $director !== '' ? $director : null,
                'duracion_min'    => $duracionMin,
                'fecha_estreno'   => $fechaEstrenoValida,
                'idioma_original' => $idiomaOriginal !== '' ? $idiomaOriginal : null,
                'activa'          => $activa,
                'id'              => $id,
            ]);

            header('Location: index.php?msg=' . urlencode('Película actualizada.'));
            exit;
        } catch (PDOException $e) {
            $error = 'Error al actualizar: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="max-w-lg mx-auto bg-white p-6 rounded-xl shadow">
    <h1 class="text-xl font-bold mb-4">Editar Película</h1>

    <?php if ($error): ?>
        <div class="bg-rose-100 text-rose-700 p-3 rounded mb-4 text-sm"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php
    $textoBoton = 'Actualizar';
    $mostrarActiva = true;
    $mostrarFuncion = false;
    require __DIR__ . '/../../includes/forms/form_pelicula.php';
    ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>