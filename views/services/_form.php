<?php

/**
 * Parcial: campos del formulario de Servicio (compartido por create y edit)
 *
 * CLIENTE: captura los datos; la validación real ocurre en el SERVIDOR.
 * Variables: $service, $errors, $statuses, $csrfToken
 */

$statusLabels = ['active' => 'Activo', 'inactive' => 'Inactivo'];
?>
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

<div class="form-group">
    <label for="name">Nombre del servicio *</label>
    <input type="text" id="name" name="name" required maxlength="100" placeholder="Ej. Entrenamiento personal"
           value="<?php echo htmlspecialchars((string) ($service['name'] ?? '')); ?>"
           class="<?php echo htmlspecialchars(isset($errors['name']) ? 'error' : ''); ?>">
    <?php if (isset($errors['name'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['name']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="description">Descripción</label>
    <textarea id="description" name="description" rows="3" maxlength="255"><?php echo htmlspecialchars((string) ($service['description'] ?? '')); ?></textarea>
    <?php if (isset($errors['description'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['description']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="price">Precio (USD) *</label>
    <input type="number" id="price" name="price" required min="0" max="9999.99" step="0.01"
           value="<?php echo htmlspecialchars((string) ($service['price'] ?? '')); ?>"
           class="<?php echo htmlspecialchars(isset($errors['price']) ? 'error' : ''); ?>">
    <?php if (isset($errors['price'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['price']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="duration_minutes">Duración (minutos) *</label>
    <input type="number" id="duration_minutes" name="duration_minutes" required min="1" max="600" step="1"
           value="<?php echo htmlspecialchars((string) ($service['duration_minutes'] ?? '')); ?>"
           class="<?php echo htmlspecialchars(isset($errors['duration_minutes']) ? 'error' : ''); ?>">
    <?php if (isset($errors['duration_minutes'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['duration_minutes']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="status">Estado *</label>
    <select id="status" name="status" required>
        <?php foreach ($statuses as $status) : ?>
            <option value="<?php echo htmlspecialchars($status); ?>"
                <?php echo htmlspecialchars(($service['status'] ?? '') === $status ? 'selected' : ''); ?>>
                <?php echo htmlspecialchars($statusLabels[$status]); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['status'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['status']); ?></span>
    <?php endif; ?>
</div>
