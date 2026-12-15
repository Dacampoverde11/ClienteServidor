<?php

/**
 * Parcial: campos del formulario de Rutina (compartido por create y edit)
 *
 * CLIENTE: captura los datos; la validación real ocurre en el SERVIDOR.
 * Variables: $routine, $errors, $members, $goals, $levels, $csrfToken
 */

$goalLabels = [
    'strength' => 'Fuerza',
    'hypertrophy' => 'Hipertrofia',
    'endurance' => 'Resistencia',
    'weight_loss' => 'Pérdida de peso',
    'flexibility' => 'Flexibilidad',
];
$levelLabels = ['beginner' => 'Principiante', 'intermediate' => 'Intermedio', 'advanced' => 'Avanzado'];
$selectedMember = (string) ($routine['member_id'] ?? '');
?>
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

<div class="form-group">
    <label for="name">Nombre de la rutina *</label>
    <input type="text" id="name" name="name" required maxlength="100" placeholder="Ej. Fuerza principiante"
           value="<?php echo htmlspecialchars((string) ($routine['name'] ?? '')); ?>"
           class="<?php echo htmlspecialchars(isset($errors['name']) ? 'error' : ''); ?>">
    <?php if (isset($errors['name'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['name']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="goal">Objetivo *</label>
    <select id="goal" name="goal" required>
        <?php foreach ($goals as $goal) : ?>
            <option value="<?php echo htmlspecialchars($goal); ?>"
                <?php echo htmlspecialchars(($routine['goal'] ?? '') === $goal ? 'selected' : ''); ?>>
                <?php echo htmlspecialchars($goalLabels[$goal]); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['goal'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['goal']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="level">Nivel *</label>
    <select id="level" name="level" required>
        <?php foreach ($levels as $level) : ?>
            <option value="<?php echo htmlspecialchars($level); ?>"
                <?php echo htmlspecialchars(($routine['level'] ?? '') === $level ? 'selected' : ''); ?>>
                <?php echo htmlspecialchars($levelLabels[$level]); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['level'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['level']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="member_id">Miembro asignado</label>
    <select id="member_id" name="member_id">
        <option value="">Sin asignar (rutina general)</option>
        <?php foreach ($members as $member) : ?>
            <?php $memberId = (string) $member['id']; ?>
            <option value="<?php echo htmlspecialchars($memberId); ?>"
                <?php echo htmlspecialchars($selectedMember === $memberId ? 'selected' : ''); ?>>
                <?php echo htmlspecialchars((string) $member['name']); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <small class="hint">Solo se pueden asignar miembros activos.</small>
    <?php if (isset($errors['member_id'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['member_id']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="description">Descripción</label>
    <textarea id="description" name="description" rows="3" maxlength="255"><?php echo htmlspecialchars((string) ($routine['description'] ?? '')); ?></textarea>
    <?php if (isset($errors['description'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['description']); ?></span>
    <?php endif; ?>
</div>
