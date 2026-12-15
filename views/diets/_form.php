<?php

/**
 * Parcial: campos del formulario de Dieta Semanal (compartido por create y edit)
 *
 * CLIENTE: captura los datos; la validación real ocurre en el SERVIDOR
 * (miembro activo, semana iniciando en lunes, un plan por miembro y semana).
 * Variables: $plan, $errors, $members, $goals, $csrfToken
 */

$goalLabels = ['weight_loss' => 'Bajar de peso', 'maintenance' => 'Mantenimiento', 'muscle_gain' => 'Ganar masa muscular'];
$selectedMember = (string) ($plan['member_id'] ?? '');
?>
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

<div class="form-group">
    <label for="member_id">Miembro *</label>
    <select id="member_id" name="member_id" required
            class="<?php echo htmlspecialchars(isset($errors['member_id']) ? 'error' : ''); ?>">
        <option value="">-- Seleccione --</option>
        <?php foreach ($members as $member) : ?>
            <option value="<?php echo htmlspecialchars((string) $member['id']); ?>"
                <?php echo htmlspecialchars($selectedMember === (string) $member['id'] ? 'selected' : ''); ?>>
                <?php echo htmlspecialchars($member['name'] . ($member['email'] !== '' ? ' (' . $member['email'] . ')' : '')); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['member_id'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['member_id']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="name">Nombre del plan *</label>
    <input type="text" id="name" name="name" required maxlength="100" placeholder="Ej. Plan definición semana 1"
           value="<?php echo htmlspecialchars((string) ($plan['name'] ?? '')); ?>"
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
                <?php echo htmlspecialchars(($plan['goal'] ?? '') === $goal ? 'selected' : ''); ?>>
                <?php echo htmlspecialchars($goalLabels[$goal]); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['goal'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['goal']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="week_start">Inicio de semana (lunes) *</label>
    <input type="date" id="week_start" name="week_start" required
           value="<?php echo htmlspecialchars((string) ($plan['week_start'] ?? '')); ?>"
           class="<?php echo htmlspecialchars(isset($errors['week_start']) ? 'error' : ''); ?>">
    <span class="hint">La semana del plan va de lunes a domingo.</span>
    <?php if (isset($errors['week_start'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['week_start']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="daily_calories">Meta de calorías diarias (kcal) *</label>
    <input type="number" id="daily_calories" name="daily_calories" required min="800" max="6000" step="1"
           value="<?php echo htmlspecialchars((string) ($plan['daily_calories'] ?? '')); ?>"
           class="<?php echo htmlspecialchars(isset($errors['daily_calories']) ? 'error' : ''); ?>">
    <?php if (isset($errors['daily_calories'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['daily_calories']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="notes">Notas</label>
    <textarea id="notes" name="notes" rows="3" maxlength="255"><?php echo htmlspecialchars((string) ($plan['notes'] ?? '')); ?></textarea>
    <?php if (isset($errors['notes'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['notes']); ?></span>
    <?php endif; ?>
</div>
