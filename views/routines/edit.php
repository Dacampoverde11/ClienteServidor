<?php

/**
 * Vista: Editar Rutina de Ejercicios
 *
 * CLIENTE: formulario precargado con los datos que envió el SERVIDOR.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Editar Rutina</h2>

<form method="POST" action="/index.php?controller=routine&action=update" class="form">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $routine['id']); ?>">
    <?php require __DIR__ . '/_form.php'; ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Actualizar</button>
        <a href="/index.php?controller=routine&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
