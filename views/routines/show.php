<?php

/**
 * Vista: Detalle de Rutina con ejercicios por día
 *
 * CLIENTE: muestra la rutina y sus ejercicios agrupados por día (1 = Lunes).
 * Agregar y quitar ejercicios se envía por POST con el token CSRF; la
 * validación real ocurre en el SERVIDOR.
 *
 * Variables del controlador: $routine, $exercisesByDay, $exercise, $errors, $days, $csrfToken
 */

require_once __DIR__ . '/../layouts/header.php';

$goalLabels = [
    'strength' => 'Fuerza',
    'hypertrophy' => 'Hipertrofia',
    'endurance' => 'Resistencia',
    'weight_loss' => 'Pérdida de peso',
    'flexibility' => 'Flexibilidad',
];
$levelLabels = ['beginner' => 'Principiante', 'intermediate' => 'Intermedio', 'advanced' => 'Avanzado'];
$routineId = (string) $routine['id'];
?>

<h2>Rutina: <?php echo htmlspecialchars($routine['name']); ?></h2>

<div class="stats">
    <div class="stat-card">
        <span class="stat-number"><?php echo htmlspecialchars($goalLabels[$routine['goal']] ?? $routine['goal']); ?></span>
        <span class="stat-label">Objetivo</span>
    </div>
    <div class="stat-card">
        <span class="stat-number"><?php echo htmlspecialchars($levelLabels[$routine['level']] ?? $routine['level']); ?></span>
        <span class="stat-label">Nivel</span>
    </div>
    <div class="stat-card">
        <span class="stat-number"><?php echo htmlspecialchars($routine['member_name'] ?? 'General'); ?></span>
        <span class="stat-label">Miembro</span>
    </div>
</div>

<?php if (!empty($routine['description'])) : ?>
    <p class="hint"><?php echo htmlspecialchars($routine['description']); ?></p>
<?php endif; ?>

<div class="actions">
    <a href="/index.php?controller=routine&action=edit&id=<?php echo htmlspecialchars($routineId); ?>"
       class="btn btn-secondary">Editar rutina</a>
    <a href="/index.php?controller=routine&action=index" class="btn btn-secondary">Volver al listado</a>
</div>

<h3>Ejercicios por día</h3>

<?php if (empty($exercisesByDay)) : ?>
    <p class="text-center">La rutina aún no tiene ejercicios</p>
<?php endif; ?>

<?php foreach ($days as $dayNumber => $dayName) : ?>
    <?php if (empty($exercisesByDay[$dayNumber])) {
        continue;
    } ?>
    <h4><?php echo htmlspecialchars($dayName); ?></h4>
    <table class="table">
        <thead>
            <tr>
                <th>Ejercicio</th>
                <th>Series</th>
                <th>Repeticiones</th>
                <th>Descanso</th>
                <th>Notas</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($exercisesByDay[$dayNumber] as $row) : ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($row['exercise_name']); ?></strong></td>
                    <td><?php echo htmlspecialchars((string) $row['sets']); ?></td>
                    <td><?php echo htmlspecialchars((string) $row['reps']); ?></td>
                    <td><?php echo htmlspecialchars((string) $row['rest_seconds']); ?> s</td>
                    <td><?php echo htmlspecialchars($row['notes'] ?? '-'); ?></td>
                    <td class="actions-cell">
                        <form method="POST" action="/index.php?controller=routine&action=deleteExercise"
                              class="inline-form" onsubmit="return confirm('¿Quitar este ejercicio de la rutina?')">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                            <input type="hidden" name="routine_id" value="<?php echo htmlspecialchars($routineId); ?>">
                            <input type="hidden" name="exercise_id" value="<?php echo htmlspecialchars((string) $row['id']); ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Quitar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endforeach; ?>

<h3>Agregar ejercicio</h3>

<form method="POST" action="/index.php?controller=routine&action=addExercise" class="form">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
    <input type="hidden" name="routine_id" value="<?php echo htmlspecialchars($routineId); ?>">

    <div class="form-group">
        <label for="day_of_week">Día *</label>
        <select id="day_of_week" name="day_of_week" required>
            <?php foreach ($days as $dayNumber => $dayName) : ?>
                <option value="<?php echo htmlspecialchars((string) $dayNumber); ?>"
                    <?php echo htmlspecialchars(($exercise['day_of_week'] ?? '') === (string) $dayNumber ? 'selected' : ''); ?>>
                    <?php echo htmlspecialchars($dayName); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['day_of_week'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['day_of_week']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="exercise_name">Ejercicio *</label>
        <input type="text" id="exercise_name" name="exercise_name" required maxlength="100" placeholder="Ej. Sentadilla"
               value="<?php echo htmlspecialchars((string) ($exercise['exercise_name'] ?? '')); ?>"
               class="<?php echo htmlspecialchars(isset($errors['exercise_name']) ? 'error' : ''); ?>">
        <?php if (isset($errors['exercise_name'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['exercise_name']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="sets">Series *</label>
        <input type="number" id="sets" name="sets" required min="1" max="20" step="1"
               value="<?php echo htmlspecialchars((string) ($exercise['sets'] ?? '')); ?>"
               class="<?php echo htmlspecialchars(isset($errors['sets']) ? 'error' : ''); ?>">
        <?php if (isset($errors['sets'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['sets']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="reps">Repeticiones *</label>
        <input type="number" id="reps" name="reps" required min="1" max="100" step="1"
               value="<?php echo htmlspecialchars((string) ($exercise['reps'] ?? '')); ?>"
               class="<?php echo htmlspecialchars(isset($errors['reps']) ? 'error' : ''); ?>">
        <?php if (isset($errors['reps'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['reps']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="rest_seconds">Descanso (segundos) *</label>
        <input type="number" id="rest_seconds" name="rest_seconds" required min="0" max="600" step="1"
               value="<?php echo htmlspecialchars((string) ($exercise['rest_seconds'] ?? '')); ?>"
               class="<?php echo htmlspecialchars(isset($errors['rest_seconds']) ? 'error' : ''); ?>">
        <?php if (isset($errors['rest_seconds'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['rest_seconds']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="notes">Notas</label>
        <input type="text" id="notes" name="notes" maxlength="255" placeholder="Ej. Bajar en 3 segundos"
               value="<?php echo htmlspecialchars((string) ($exercise['notes'] ?? '')); ?>">
        <?php if (isset($errors['notes'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['notes']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Agregar ejercicio</button>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
