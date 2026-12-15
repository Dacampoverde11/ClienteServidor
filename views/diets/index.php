<?php

/**
 * Vista: Dietas Semanales
 *
 * CLIENTE: se renderiza en el navegador con los datos que envió el SERVIDOR.
 * Eliminar se envía por POST con el token CSRF.
 *
 * Variables del controlador: $plans, $csrfToken
 */

require_once __DIR__ . '/../layouts/header.php';

$goalLabels = ['weight_loss' => 'Bajar de peso', 'maintenance' => 'Mantenimiento', 'muscle_gain' => 'Ganar masa muscular'];
$goalBadges = ['weight_loss' => 'warning', 'maintenance' => 'info', 'muscle_gain' => 'success'];
?>

<h2>Alimentación - Dietas Semanales</h2>

<div class="actions">
    <a href="/index.php?controller=diet&action=create" class="btn btn-primary">➕ Nueva Dieta</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Semana (lunes)</th>
            <th>Miembro</th>
            <th>Plan</th>
            <th>Objetivo</th>
            <th>Meta diaria</th>
            <th>Comidas</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($plans)) : ?>
            <tr>
                <td colspan="7" class="text-center">No hay dietas registradas</td>
            </tr>
        <?php else : ?>
            <?php foreach ($plans as $plan) : ?>
                <?php $planId = (string) $plan['id']; ?>
                <tr>
                    <td><?php echo htmlspecialchars((string) $plan['week_start']); ?></td>
                    <td><?php echo htmlspecialchars($plan['member_name']); ?></td>
                    <td><strong><?php echo htmlspecialchars($plan['name']); ?></strong></td>
                    <td>
                        <span class="badge badge-<?php echo htmlspecialchars($goalBadges[$plan['goal']] ?? 'info'); ?>">
                            <?php echo htmlspecialchars($goalLabels[$plan['goal']] ?? $plan['goal']); ?>
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars((string) $plan['daily_calories']); ?> kcal</td>
                    <td><?php echo htmlspecialchars((string) $plan['meal_count']); ?></td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=diet&action=show&id=<?php echo htmlspecialchars($planId); ?>"
                           class="btn btn-sm btn-primary">Ver semana</a>
                        <a href="/index.php?controller=diet&action=edit&id=<?php echo htmlspecialchars($planId); ?>"
                           class="btn btn-sm btn-secondary">Editar</a>
                        <form method="POST" action="/index.php?controller=diet&action=delete" class="inline-form"
                              onsubmit="return confirm('¿Está seguro de eliminar este plan y todas sus comidas?')">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($planId); ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
