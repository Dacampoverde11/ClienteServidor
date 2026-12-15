<?php

/**
 * Parcial: campos del formulario de Producto (compartido por create y edit)
 *
 * CLIENTE: captura los datos; la validación real ocurre en el SERVIDOR.
 * El stock inicial solo se muestra al crear; luego cambia con movimientos.
 * Variables: $product, $errors, $isNew, $categories, $statuses, $csrfToken
 */

$categoryLabels = ['supplement' => 'Suplemento', 'drink' => 'Bebida', 'apparel' => 'Ropa', 'accessory' => 'Accesorio'];
$statusLabels = ['active' => 'Activo', 'inactive' => 'Inactivo'];
?>
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

<div class="form-group">
    <label for="sku">SKU *</label>
    <input type="text" id="sku" name="sku" required maxlength="20" pattern="[A-Za-z0-9\-]{1,20}" placeholder="Ej. SUP-003"
           value="<?php echo htmlspecialchars((string) ($product['sku'] ?? '')); ?>"
           class="<?php echo htmlspecialchars(isset($errors['sku']) ? 'error' : ''); ?>">
    <span class="hint">Solo letras, números y guiones; se guarda en mayúsculas.</span>
    <?php if (isset($errors['sku'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['sku']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="name">Nombre del producto *</label>
    <input type="text" id="name" name="name" required maxlength="100" placeholder="Ej. Proteína Whey 2 lb"
           value="<?php echo htmlspecialchars((string) ($product['name'] ?? '')); ?>"
           class="<?php echo htmlspecialchars(isset($errors['name']) ? 'error' : ''); ?>">
    <?php if (isset($errors['name'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['name']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="category">Categoría *</label>
    <select id="category" name="category" required>
        <?php foreach ($categories as $category) : ?>
            <option value="<?php echo htmlspecialchars($category); ?>"
                <?php echo htmlspecialchars(($product['category'] ?? '') === $category ? 'selected' : ''); ?>>
                <?php echo htmlspecialchars($categoryLabels[$category]); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['category'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['category']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="price">Precio (USD) *</label>
    <input type="number" id="price" name="price" required min="0" max="9999.99" step="0.01"
           value="<?php echo htmlspecialchars((string) ($product['price'] ?? '')); ?>"
           class="<?php echo htmlspecialchars(isset($errors['price']) ? 'error' : ''); ?>">
    <?php if (isset($errors['price'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['price']); ?></span>
    <?php endif; ?>
</div>

<?php if ($isNew) : ?>
    <div class="form-group">
        <label for="stock">Stock inicial *</label>
        <input type="number" id="stock" name="stock" required min="0" max="100000" step="1"
               value="<?php echo htmlspecialchars((string) ($product['stock'] ?? '')); ?>"
               class="<?php echo htmlspecialchars(isset($errors['stock']) ? 'error' : ''); ?>">
        <span class="hint">Después de crear, el stock cambia solo con movimientos de entrada/salida.</span>
        <?php if (isset($errors['stock'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['stock']); ?></span>
        <?php endif; ?>
    </div>
<?php else : ?>
    <div class="form-group">
        <label>Stock actual</label>
        <p><strong><?php echo htmlspecialchars((string) ($product['stock'] ?? '0')); ?></strong> unidades</p>
        <span class="hint">Para modificarlo registre un movimiento de stock.</span>
    </div>
<?php endif; ?>

<div class="form-group">
    <label for="min_stock">Stock mínimo *</label>
    <input type="number" id="min_stock" name="min_stock" required min="0" max="10000" step="1"
           value="<?php echo htmlspecialchars((string) ($product['min_stock'] ?? '')); ?>"
           class="<?php echo htmlspecialchars(isset($errors['min_stock']) ? 'error' : ''); ?>">
    <span class="hint">Se alerta "Stock bajo" cuando el stock es menor o igual a este valor.</span>
    <?php if (isset($errors['min_stock'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['min_stock']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="status">Estado *</label>
    <select id="status" name="status" required>
        <?php foreach ($statuses as $status) : ?>
            <option value="<?php echo htmlspecialchars($status); ?>"
                <?php echo htmlspecialchars(($product['status'] ?? '') === $status ? 'selected' : ''); ?>>
                <?php echo htmlspecialchars($statusLabels[$status]); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['status'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['status']); ?></span>
    <?php endif; ?>
</div>
