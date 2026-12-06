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

if ($id > 0) {
    try {
        $stmt = $pdo->prepare("UPDATE peliculas SET activa = 0 WHERE id_pelicula = :id");
        $stmt->execute(['id' => $id]);
        header('Location: index.php?msg=' . urlencode('Película desactivada.'));
        exit;
    } catch (PDOException $e) {
        header('Location: index.php?msg=' . urlencode('No se pudo desactivar: ' . $e->getMessage()));
        exit;
    }
}

header('Location: index.php');
exit;