<?php

/**
 * Vista: Catálogo de Servicios
 *
 * CLIENTE: se renderiza en el navegador con los datos que envió el SERVIDOR.
 * Eliminar se envía por POST con el token CSRF.
 *
 * Variables del controlador: $services, $counts, $csrfToken
 */

require_once __DIR__ . '/../layouts/header.php';

$statusLabels = ['active' => 'Activo', 'inactive' => 'Inactivo'];
$statusBadges = ['active' => 'success', 'inactive' => 'warning'];
?>

<h2>Servicios del Gimnasio</h2>

<div class="stats">
    <?php foreach ($statusLabels as $statusKey => $statusLabel) : ?>
        <div class="stat-card">
            <span class="stat-number"><?php echo htmlspecialchars((string) $counts[$statusKey]); ?></span>
            <span class="stat-label"><?php echo htmlspecialchars($statusLabel); ?></span>
        </div>
    <?php endforeach; ?>
</div>

<div class="actions">
    <a href="/index.php?controller=service&action=create" class="btn btn-primary">➕ Nuevo Servicio</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Servicio</th>
            <th>Descripción</th>
            <th>Precio</th>
            <th>Duración</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($services)) : ?>
            <tr>
                <td colspan="6" class="text-center">No hay servicios registrados</td>
            </tr>
        <?php else : ?>
            <?php foreach ($services as $service) : ?>
                <?php $serviceId = (string) $service['id']; ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($service['name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($service['description'] ?? '-'); ?></td>
                    <td>$<?php echo htmlspecialchars(number_format((float) $service['price'], 2)); ?></td>
                    <td><?php echo htmlspecialchars((string) $service['duration_minutes']); ?> min</td>
                    <td>
                        <span class="badge badge-<?php echo htmlspecialchars($statusBadges[$service['status']] ?? 'warning'); ?>">
                            <?php echo htmlspecialchars($statusLabels[$service['status']] ?? $service['status']); ?>
                        </span>
                    </td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=service&action=edit&id=<?php echo htmlspecialchars($serviceId); ?>"
                           class="btn btn-sm btn-secondary">Editar</a>
                        <form method="POST" action="/index.php?controller=service&action=delete" class="inline-form"
                              onsubmit="return confirm('¿Está seguro de eliminar este servicio?')">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($serviceId); ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
