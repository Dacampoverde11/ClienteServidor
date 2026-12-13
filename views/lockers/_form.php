<?php

/**
 * Parcial: campos del formulario de Casillero (compartido por create y edit)
 *
 * CLIENTE: captura los datos; la validación real ocurre en el SERVIDOR.
 * Variables: $locker, $errors, $sizes, $statuses, $csrfToken
 */

$sizeLabels = ['small' => 'Pequeño', 'medium' => 'Mediano', 'large' => 'Grande'];
$statusLabels = ['available' => 'Disponible', 'maintenance' => 'Mantenimiento'];
$isOccupied = ($locker['status'] ?? '') === 'occupied';
?>
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

<div class="form-group">
    <label for="code">Código *</label>
    <input type="text" id="code" name="code" required maxlength="10" pattern="[A-Za-z0-9\-]{1,10}"
           placeholder="Ej. A-01"
           value="<?php echo htmlspecialchars((string) ($locker['code'] ?? '')); ?>"
           class="<?php echo htmlspecialchars(isset($errors['code']) ? 'error' : ''); ?>">
    <?php if (isset($errors['code'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['code']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="location">Ubicación *</label>
    <input type="text" id="location" name="location" required maxlength="100"
           placeholder="Ej. Vestidor Hombres - Pasillo 1"
           value="<?php echo htmlspecialchars((string) ($locker['location'] ?? '')); ?>"
           class="<?php echo htmlspecialchars(isset($errors['location']) ? 'error' : ''); ?>">
    <?php if (isset($errors['location'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['location']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="size">Tamaño *</label>
    <select id="size" name="size" required>
        <?php foreach ($sizes as $size) : ?>
            <option value="<?php echo htmlspecialchars($size); ?>"
                <?php echo htmlspecialchars(($locker['size'] ?? '') === $size ? 'selected' : ''); ?>>
                <?php echo htmlspecialchars($sizeLabels[$size]); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['size'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['size']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="monthly_price">Precio mensual (USD) *</label>
    <input type="number" id="monthly_price" name="monthly_price" required min="0" max="9999.99" step="0.01"
           value="<?php echo htmlspecialchars((string) ($locker['monthly_price'] ?? '')); ?>"
           class="<?php echo htmlspecialchars(isset($errors['monthly_price']) ? 'error' : ''); ?>">
    <?php if (isset($errors['monthly_price'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['monthly_price']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="status">Estado *</label>
    <?php if ($isOccupied) : ?>
        <p class="hint">Ocupado por <strong><?php echo htmlspecialchars((string) ($locker['member_name'] ?? '')); ?></strong>.
            Use «Liberar» en el listado para cambiar su estado.</p>
        <input type="hidden" name="status" value="">
    <?php else : ?>
        <select id="status" name="status" required>
            <?php foreach ($statuses as $status) : ?>
                <option value="<?php echo htmlspecialchars($status); ?>"
                    <?php echo htmlspecialchars(($locker['status'] ?? '') === $status ? 'selected' : ''); ?>>
                    <?php echo htmlspecialchars($statusLabels[$status]); ?>
                </option>
            <?php endforeach; ?>
        </select>
    <?php endif; ?>
    <?php if (isset($errors['status'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['status']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="notes">Notas</label>
    <textarea id="notes" name="notes" rows="3" maxlength="255"><?php echo htmlspecialchars((string) ($locker['notes'] ?? '')); ?></textarea>
    <?php if (isset($errors['notes'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['notes']); ?></span>
    <?php endif; ?>
</div>
