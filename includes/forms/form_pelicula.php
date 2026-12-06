<?php

$pelicula = $pelicula ?? [];
?>
<form method="POST" class="space-y-4">
    <div>
        <label class="block text-sm font-medium mb-1">Título *</label>
        <input type="text" name="titulo" maxlength="150" value="<?= htmlspecialchars($pelicula['titulo'] ?? '') ?>" class="w-full border rounded p-2" required>
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Género *</label>
        <input type="text" name="genero" maxlength="50" value="<?= htmlspecialchars($pelicula['genero'] ?? '') ?>" class="w-full border rounded p-2" required>
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Clasificación *</label>
        <input type="text" name="clasificacion" maxlength="5" value="<?= htmlspecialchars($pelicula['clasificacion'] ?? '') ?>" placeholder="A, B, B15..." class="w-full border rounded p-2" required>
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Duración (minutos) *</label>
        <input type="number" name="duracion_min" min="1" value="<?= htmlspecialchars((string) ($pelicula['duracion_min'] ?? '')) ?>" class="w-full border rounded p-2" required>
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Director</label>
        <input type="text" name="director" maxlength="100" value="<?= htmlspecialchars($pelicula['director'] ?? '') ?>" class="w-full border rounded p-2">
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium mb-1">Fecha de estreno</label>
            <input type="date" name="fecha_estreno" value="<?= htmlspecialchars($pelicula['fecha_estreno'] ?? '') ?>" class="w-full border rounded p-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Idioma original</label>
            <input type="text" name="idioma_original" maxlength="50" value="<?= htmlspecialchars($pelicula['idioma_original'] ?? '') ?>" placeholder="Español, Inglés, Japonés..." class="w-full border rounded p-2">
        </div>
    </div>

    <?php if (!empty($mostrarFuncion)): ?>
    <div class="border-t pt-4 space-y-4">
        <h2 class="text-sm font-bold text-slate-700">Datos de la función inicial</h2>
        <div>
            <label class="block text-sm font-medium mb-1">Sala *</label>
            <select name="id_sala" class="w-full border rounded p-2 bg-white" required>
                <option value="">-- Selecciona una sala --</option>
                <?php foreach ($salas as $s): ?>
                    <option value="<?= $s['id_sala'] ?>" <?= (string) ($pelicula['id_sala'] ?? '') === (string) $s['id_sala'] ? 'selected' : '' ?>>
                        Sala <?= htmlspecialchars((string) $s['numero']) ?> (<?= htmlspecialchars($s['tipo']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Fecha y hora de la función *</label>
            <input type="datetime-local" name="fecha_hora_inicio" value="<?= htmlspecialchars($pelicula['fecha_hora_inicio'] ?? '') ?>" class="w-full border rounded p-2" required>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Precio del boleto *</label>
                <input type="number" name="precio_base" min="0" step="0.01" value="<?= htmlspecialchars((string) ($pelicula['precio_base'] ?? '80.00')) ?>" class="w-full border rounded p-2" required>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Idioma de función</label>
                <input type="text" name="idioma" maxlength="30" value="<?= htmlspecialchars($pelicula['idioma'] ?? '') ?>" placeholder="Español, Subtitulada..." class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Formato</label>
                <input type="text" name="formato" maxlength="10" value="<?= htmlspecialchars($pelicula['formato'] ?? '') ?>" placeholder="2D, 3D, IMAX..." class="w-full border rounded p-2">
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div>
        <label class="block text-sm font-medium mb-1">Sinopsis</label>
        <textarea name="sinopsis" rows="3" class="w-full border rounded p-2"><?= htmlspecialchars($pelicula['sinopsis'] ?? '') ?></textarea>
    </div>
    <?php if (!empty($mostrarActiva)): ?>
    <div>
        <label class="inline-flex items-center gap-2 text-sm">
            <input type="checkbox" name="activa" <?= !empty($pelicula['activa']) ? 'checked' : '' ?>>
            Película activa
        </label>
    </div>
    <?php endif; ?>
    <div class="flex gap-3">
        <button type="submit" class="bg-slate-900 text-white px-4 py-2 rounded"><?= htmlspecialchars($textoBoton) ?></button>
        <a href="index.php" class="border px-4 py-2 rounded">Cancelar</a>
    </div>
</form>