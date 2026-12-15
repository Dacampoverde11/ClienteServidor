<?php

/**
 * Vista: Editar Producto
 *
 * CLIENTE: formulario precargado con los datos que envió el SERVIDOR.
 * El stock no se edita aquí: se modifica con movimientos de entrada/salida.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Editar Producto</h2>

<form method="POST" action="/index.php?controller=product&action=update" class="form">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $product['id']); ?>">
    <?php require __DIR__ . '/_form.php'; ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Actualizar</button>
        <a href="/index.php?controller=product&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
