<?php

/**
 * Vista: Crear Dieta Semanal
 *
 * CLIENTE: formulario que envía los datos al SERVIDOR mediante POST.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Nueva Dieta Semanal</h2>

<?php if (empty($members)) : ?>
    <div class="alert alert-error">No hay miembros activos para asignar un plan de dieta.</div>
<?php endif; ?>

<form method="POST" action="/index.php?controller=diet&action=store" class="form">
    <?php require __DIR__ . '/_form.php'; ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=diet&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
