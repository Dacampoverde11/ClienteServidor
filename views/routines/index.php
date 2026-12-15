<?php

/**
 * Vista: Listado de Rutinas de Ejercicios
 *
 * CLIENTE: se renderiza en el navegador con los datos que envió el SERVIDOR.
 * Eliminar se envía por POST con el token CSRF.
 *
 * Variables del controlador: $routines, $csrfToken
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
$levelBadges = ['beginner' => 'success', 'intermediate' => 'info', 'advanced' => 'danger'];
?>

<h2>Rutinas de Ejercicios</h2>

<div class="actions">
    <a href="/index.php?controller=routine&action=create" class="btn btn-primary">➕ Nueva Rutina</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Rutina</th>
            <th>Objetivo</th>
            <th>Nivel</th>
            <th>Miembro</th>
            <th>Ejercicios</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($routines)) : ?>
            <tr>
                <td colspan="6" class="text-center">No hay rutinas registradas</td>
            </tr>
        <?php else : ?>
            <?php foreach ($routines as $routine) : ?>
                <?php $routineId = (string) $routine['id']; ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($routine['name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($goalLabels[$routine['goal']] ?? $routine['goal']); ?></td>
                    <td>
                        <span class="badge badge-<?php echo htmlspecialchars($levelBadges[$routine['level']] ?? 'info'); ?>">
                            <?php echo htmlspecialchars($levelLabels[$routine['level']] ?? $routine['level']); ?>
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars($routine['member_name'] ?? 'General'); ?></td>
                    <td><?php echo htmlspecialchars((string) $routine['exercise_count']); ?></td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=routine&action=show&id=<?php echo htmlspecialchars($routineId); ?>"
                           class="btn btn-sm btn-primary">Ver</a>
                        <a href="/index.php?controller=routine&action=edit&id=<?php echo htmlspecialchars($routineId); ?>"
                           class="btn btn-sm btn-secondary">Editar</a>
                        <form method="POST" action="/index.php?controller=routine&action=delete" class="inline-form"
                              onsubmit="return confirm('¿Está seguro de eliminar esta rutina y todos sus ejercicios?')">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($routineId); ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
