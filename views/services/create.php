<?php

/**
 * Vista: Crear Servicio
 *
 * CLIENTE: formulario que envía los datos al SERVIDOR mediante POST.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Nuevo Servicio</h2>

<form method="POST" action="/index.php?controller=service&action=store" class="form">
    <?php require __DIR__ . '/_form.php'; ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=service&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
