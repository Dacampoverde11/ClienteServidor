<?php

/**
 * Vista: Editar Dieta Semanal
 *
 * CLIENTE: formulario precargado con los datos que envió el SERVIDOR.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Editar Dieta Semanal</h2>

<form method="POST" action="/index.php?controller=diet&action=update" class="form">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $plan['id']); ?>">
    <?php require __DIR__ . '/_form.php'; ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Actualizar</button>
        <a href="/index.php?controller=diet&action=show&id=<?php echo htmlspecialchars((string) $plan['id']); ?>"
           class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
