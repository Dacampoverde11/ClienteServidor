<?php

/**
 * Vista: Movimiento de Stock de un Producto
 *
 * CLIENTE: registra una entrada o salida; el SERVIDOR aplica el movimiento de
 * forma atómica e impide que el stock quede negativo.
 *
 * Variables del controlador: $product, $movement, $errors, $movements, $csrfToken
 */

require_once __DIR__ . '/../layouts/header.php';

$movementLabels = ['in' => 'Entrada', 'out' => 'Salida'];
?>

<h2>Movimiento de Stock</h2>

<div class="stats">
    <div class="stat-card">
        <span class="stat-number"><?php echo htmlspecialchars((string) $product['stock']); ?></span>
        <span class="stat-label">Stock actual</span>
    </div>
    <div class="stat-card">
        <span class="stat-number"><?php echo htmlspecialchars((string) $product['min_stock']); ?></span>
        <span class="stat-label">Stock mínimo</span>
    </div>
</div>

<p>
    <strong><?php echo htmlspecialchars($product['name']); ?></strong>
    (SKU <?php echo htmlspecialchars($product['sku']); ?>)
</p>

<form method="POST" action="/index.php?controller=product&action=stockStore" class="form">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $product['id']); ?>">

    <div class="form-group">
        <label for="type">Tipo de movimiento *</label>
        <select id="type" name="type" required>
            <?php foreach ($movements as $type) : ?>
                <option value="<?php echo htmlspecialchars($type); ?>"
                    <?php echo htmlspecialchars(($movement['type'] ?? '') === $type ? 'selected' : ''); ?>>
                    <?php echo htmlspecialchars($movementLabels[$type]); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['type'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['type']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="quantity">Cantidad *</label>
        <input type="number" id="quantity" name="quantity" required min="1" max="10000" step="1"
               value="<?php echo htmlspecialchars((string) ($movement['quantity'] ?? '')); ?>"
               class="<?php echo htmlspecialchars(isset($errors['quantity']) ? 'error' : ''); ?>">
        <?php if (isset($errors['quantity'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['quantity']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Registrar movimiento</button>
        <a href="/index.php?controller=product&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
