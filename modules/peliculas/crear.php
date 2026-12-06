<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';

if (($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: index.php?msg=' . urlencode('Solo el administrador puede modificar películas.'));
    exit;
}

requiereEscritura();

$pdo = obtenerConexionActual();
$error = '';
$pelicula = [];
$salas = $pdo->query("SELECT id_sala, numero, tipo FROM salas ORDER BY numero")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo         = trim($_POST['titulo'] ?? '');
    $genero         = trim($_POST['genero'] ?? '');
    $clasificacion  = trim($_POST['clasificacion'] ?? '');
    $duracionMin    = (int) ($_POST['duracion_min'] ?? 0);
    $director       = trim($_POST['director'] ?? '');
    $fechaEstreno   = trim($_POST['fecha_estreno'] ?? '');
    $idiomaOriginal = trim($_POST['idioma_original'] ?? '');
    $sinopsis       = trim($_POST['sinopsis'] ?? '');
    $idSala         = (int) ($_POST['id_sala'] ?? 0);
    $inicio         = DateTime::createFromFormat('Y-m-d\TH:i', $_POST['fecha_hora_inicio'] ?? '');
    $precioBase     = (float) ($_POST['precio_base'] ?? -1);
    $idiomaFunc     = trim($_POST['idioma'] ?? '');
    $formatoFunc    = trim($_POST['formato'] ?? '');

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
        $error = 'Completa los campos obligatorios y verifica que la duración sea mayor a 0.';
    } elseif ($error === '' && ($idSala <= 0 || !in_array($idSala, array_column($salas, 'id_sala')))) {
        $error = 'Selecciona una sala válida.';
    } elseif ($error === '' && !$inicio) {
        $error = 'Indica la fecha y hora de la función.';
    } elseif ($error === '' && $precioBase < 0) {
        $error = 'El precio del boleto no puede ser negativo.';
    }

    if ($error !== '') {
        $pelicula = $_POST;
    } else {
        $fin = clone $inicio;
        $fin->modify('+' . $duracionMin . ' minutes');

        try {
            // La sala no puede tener otra función que se empalme con este horario
            $stmtSala = $pdo->prepare("SELECT COUNT(*) FROM funciones
                                       WHERE id_sala = :sala AND fecha_hora_inicio < :fin AND fecha_hora_fin > :inicio");
            $stmtSala->execute([
                'sala'   => $idSala,
                'fin'    => $fin->format('Y-m-d H:i:s'),
                'inicio' => $inicio->format('Y-m-d H:i:s'),
            ]);
            if ((int) $stmtSala->fetchColumn() > 0) {
                $error = 'Esa sala ya tiene una función en ese horario.';
                $pelicula = $_POST;
            } else {
                $pdo->beginTransaction();

                $sql = "INSERT INTO peliculas (titulo, sinopsis, genero, clasificacion, director, duracion_min, fecha_estreno, idioma_original, activa)
                        VALUES (:titulo, :sinopsis, :genero, :clasificacion, :director, :duracion_min, :fecha_estreno, :idioma_original, 1)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'titulo'          => $titulo,
                    'sinopsis'        => $sinopsis !== '' ? $sinopsis : null,
                    'genero'          => $genero,
                    'clasificacion'   => $clasificacion,
                    'director'        => $director !== '' ? $director : null,
                    'duracion_min'    => $duracionMin,
                    'fecha_estreno'   => $fechaEstrenoValida,
                    'idioma_original' => $idiomaOriginal !== '' ? $idiomaOriginal : null,
                ]);
                $idPelicula = (int) $pdo->lastInsertId();

                $stmtFuncion = $pdo->prepare("INSERT INTO funciones (id_pelicula, id_sala, fecha_hora_inicio, fecha_hora_fin, precio_base, idioma, formato)
                                              VALUES (:pelicula, :sala, :inicio, :fin, :precio, :idioma, :formato)");
                $stmtFuncion->execute([
                    'pelicula' => $idPelicula,
                    'sala'     => $idSala,
                    'inicio'   => $inicio->format('Y-m-d H:i:s'),
                    'fin'      => $fin->format('Y-m-d H:i:s'),
                    'precio'   => $precioBase,
                    'idioma'   => $idiomaFunc !== '' ? $idiomaFunc : null,
                    'formato'  => $formatoFunc !== '' ? $formatoFunc : null,
                ]);

                $pdo->commit();

                header('Location: index.php?msg=' . urlencode('Película y función registradas correctamente.'));
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Error al guardar: ' . $e->getMessage();
            $pelicula = $_POST;
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="max-w-lg mx-auto bg-white p-6 rounded-xl shadow">
    <h1 class="text-xl font-bold mb-4">Nueva Película</h1>

    <?php if ($error): ?>
        <div class="bg-rose-100 text-rose-700 p-3 rounded mb-4 text-sm"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php
    $textoBoton = 'Guardar';
    $mostrarActiva = false;
    $mostrarFuncion = true;
    require __DIR__ . '/../../includes/forms/form_pelicula.php';
    ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>