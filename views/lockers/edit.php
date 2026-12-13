<?php

/**
 * Vista: Editar Casillero
 *
 * CLIENTE: muestra los datos que envió el SERVIDOR y permite modificarlos.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Editar Casillero <?php echo htmlspecialchars((string) $locker['code']); ?></h2>

<form method="POST" action="/index.php?controller=locker&action=update" class="form">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $locker['id']); ?>">
    <?php require __DIR__ . '/_form.php'; ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Actualizar</button>
        <a href="/index.php?controller=locker&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
