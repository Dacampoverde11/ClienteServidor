<?php

/**
 * Vista: Dieta Semanal (grilla comidas × días)
 *
 * CLIENTE: muestra la semana que armó el SERVIDOR. Guardar una comida crea o
 * reemplaza la del mismo día y tipo; eliminar se envía por POST con token CSRF.
 * Los totales por día se comparan con la meta diaria del plan.
 *
 * Variables del controlador: $plan, $grid, $totals, $mealForm, $errors,
 * $days, $mealTypes, $csrfToken
 */

require_once __DIR__ . '/../layouts/header.php';

$goalLabels = ['weight_loss' => 'Bajar de peso', 'maintenance' => 'Mantenimiento', 'muscle_gain' => 'Ganar masa muscular'];
$mealLabels = [
    'breakfast' => 'Desayuno',
    'morning_snack' => 'Media mañana',
    'lunch' => 'Almuerzo',
    'afternoon_snack' => 'Media tarde',
    'dinner' => 'Cena',
];
$planId = (string) $plan['id'];
$target = (int) $plan['daily_calories'];
$weekStart = new DateTimeImmutable((string) $plan['week_start']);
?>

<h2><?php echo htmlspecialchars($plan['name']); ?></h2>
<p class="hint">
    <?php echo htmlspecialchars($plan['member_name'] . ' · ' . ($goalLabels[$plan['goal']] ?? $plan['goal'])
        . ' · Semana del ' . $weekStart->format('d/m/Y') . ' al ' . $weekStart->modify('+6 days')->format('d/m/Y')); ?>
</p>
<?php if (!empty($plan['notes'])) : ?>
    <p class="hint"><?php echo htmlspecialchars('Notas: ' . $plan['notes']); ?></p>
<?php endif; ?>

<div class="stats">
    <div class="stat-card">
        <span class="stat-number"><?php echo htmlspecialchars((string) $target); ?></span>
        <span class="stat-label">Meta diaria (kcal)</span>
    </div>
    <div class="stat-card">
        <span class="stat-number"><?php echo htmlspecialchars((string) array_sum($totals)); ?></span>
        <span class="stat-label">Total semanal (kcal)</span>
    </div>
</div>

<div class="actions">
    <a href="/index.php?controller=diet&action=index" class="btn btn-secondary">Volver</a>
    <a href="/index.php?controller=diet&action=edit&id=<?php echo htmlspecialchars($planId); ?>"
       class="btn btn-warning">Editar plan</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Comida</th>
            <?php foreach ($days as $dayNumber => $dayName) : ?>
                <th>
                    <?php echo htmlspecialchars($dayName); ?><br>
                    <small><?php echo htmlspecialchars($weekStart->modify('+' . ($dayNumber - 1) . ' days')->format('d/m')); ?></small>
                </th>
            <?php endforeach; ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($mealTypes as $mealType) : ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($mealLabels[$mealType]); ?></strong></td>
                <?php foreach (array_keys($days) as $dayNumber) : ?>
                    <td>
                        <?php if (isset($grid[$mealType][$dayNumber])) : ?>
                            <?php $meal = $grid[$mealType][$dayNumber]; ?>
                            <?php echo htmlspecialchars($meal['description']); ?><br>
                            <span class="badge badge-info"><?php echo htmlspecialchars((string) $meal['calories']); ?> kcal</span>
                            <form method="POST" action="/index.php?controller=diet&action=deleteMeal" class="inline-form"
                                  onsubmit="return confirm('¿Eliminar esta comida?')">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                <input type="hidden" name="plan_id" value="<?php echo htmlspecialchars($planId); ?>">
                                <input type="hidden" name="meal_id" value="<?php echo htmlspecialchars((string) $meal['id']); ?>">
                                <button type="submit" class="btn btn-sm btn-danger" title="Eliminar">✕</button>
                            </form>
                        <?php else : ?>
                            <span class="hint">-</span>
                        <?php endif; ?>
                    </td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr>
            <th>Total / meta</th>
            <?php foreach ($totals as $dayTotal) : ?>
                <th>
                    <span class="badge badge-<?php echo htmlspecialchars($dayTotal > $target ? 'danger' : 'success'); ?>">
                        <?php echo htmlspecialchars($dayTotal . ' / ' . $target); ?>
                    </span>
                </th>
            <?php endforeach; ?>
        </tr>
    </tfoot>
</table>

<h3>Agregar o reemplazar comida</h3>
<p class="hint">Si ya existe una comida para ese día y tipo, se reemplaza.</p>

<form method="POST" action="/index.php?controller=diet&action=saveMeal" class="form">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
    <input type="hidden" name="plan_id" value="<?php echo htmlspecialchars($planId); ?>">

    <div class="form-group">
        <label for="day_of_week">Día *</label>
        <select id="day_of_week" name="day_of_week" required>
            <?php foreach ($days as $dayNumber => $dayName) : ?>
                <option value="<?php echo htmlspecialchars((string) $dayNumber); ?>"
                    <?php echo htmlspecialchars(($mealForm['day_of_week'] ?? '') === (string) $dayNumber ? 'selected' : ''); ?>>
                    <?php echo htmlspecialchars($dayName); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['day_of_week'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['day_of_week']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="meal_type">Tipo de comida *</label>
        <select id="meal_type" name="meal_type" required>
            <?php foreach ($mealTypes as $mealType) : ?>
                <option value="<?php echo htmlspecialchars($mealType); ?>"
                    <?php echo htmlspecialchars(($mealForm['meal_type'] ?? '') === $mealType ? 'selected' : ''); ?>>
                    <?php echo htmlspecialchars($mealLabels[$mealType]); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['meal_type'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['meal_type']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="description">Descripción *</label>
        <input type="text" id="description" name="description" required maxlength="255"
               placeholder="Ej. Avena con frutos rojos y yogur griego"
               value="<?php echo htmlspecialchars((string) ($mealForm['description'] ?? '')); ?>"
               class="<?php echo htmlspecialchars(isset($errors['description']) ? 'error' : ''); ?>">
        <?php if (isset($errors['description'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['description']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="calories">Calorías (kcal) *</label>
        <input type="number" id="calories" name="calories" required min="0" max="3000" step="1"
               value="<?php echo htmlspecialchars((string) ($mealForm['calories'] ?? '')); ?>"
               class="<?php echo htmlspecialchars(isset($errors['calories']) ? 'error' : ''); ?>">
        <?php if (isset($errors['calories'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['calories']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar comida</button>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
