<?php

/**
 * Vista: Lista de Casilleros
 *
 * CLIENTE: se renderiza en el navegador con los datos que el SERVIDOR envió.
 * Las acciones que modifican datos (liberar, eliminar) se envían por POST
 * con el token CSRF emitido por el SERVIDOR.
 *
 * Variables del controlador: $lockers, $counts, $csrfToken, $today
 */

require_once __DIR__ . '/../layouts/header.php';

$statusLabels = ['available' => 'Disponible', 'occupied' => 'Ocupado', 'maintenance' => 'Mantenimiento'];
$statusBadges = ['available' => 'success', 'occupied' => 'info', 'maintenance' => 'warning'];
$sizeLabels = ['small' => 'Pequeño', 'medium' => 'Mediano', 'large' => 'Grande'];
?>

<h2>Gestión de Casilleros</h2>

<!-- CLIENTE: resumen calculado por el SERVIDOR -->
<div class="stats">
    <?php foreach ($statusLabels as $statusKey => $statusLabel) : ?>
        <div class="stat-card stat-<?php echo htmlspecialchars($statusKey); ?>">
            <span class="stat-number"><?php echo htmlspecialchars((string) $counts[$statusKey]); ?></span>
            <span class="stat-label"><?php echo htmlspecialchars($statusLabel); ?></span>
        </div>
    <?php endforeach; ?>
</div>

<div class="actions">
    <a href="/index.php?controller=locker&action=create" class="btn btn-primary">➕ Nuevo Casillero</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Código</th>
            <th>Ubicación</th>
            <th>Tamaño</th>
            <th>Precio/mes</th>
            <th>Estado</th>
            <th>Miembro</th>
            <th>Vence</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($lockers)) : ?>
            <tr>
                <td colspan="8" class="text-center">No hay casilleros registrados</td>
            </tr>
        <?php else : ?>
            <?php foreach ($lockers as $locker) : ?>
                <?php
                $lockerId = (string) $locker['id'];
                $isExpired = $locker['expiration_date'] !== null && $locker['expiration_date'] < $today;
                ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($locker['code']); ?></strong></td>
                    <td><?php echo htmlspecialchars($locker['location']); ?></td>
                    <td><?php echo htmlspecialchars($sizeLabels[$locker['size']] ?? $locker['size']); ?></td>
                    <td>$<?php echo htmlspecialchars(number_format((float) $locker['monthly_price'], 2)); ?></td>
                    <td>
                        <span class="badge badge-<?php echo htmlspecialchars($statusBadges[$locker['status']] ?? 'warning'); ?>">
                            <?php echo htmlspecialchars($statusLabels[$locker['status']] ?? $locker['status']); ?>
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars($locker['member_name'] ?? '-'); ?></td>
                    <td>
                        <?php echo htmlspecialchars($locker['expiration_date'] ?? '-'); ?>
                        <?php if ($isExpired) : ?>
                            <span class="badge badge-danger">Vencido</span>
                        <?php endif; ?>
                    </td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=locker&action=edit&id=<?php echo htmlspecialchars($lockerId); ?>"
                           class="btn btn-sm btn-secondary">Editar</a>

                        <?php if ($locker['status'] === 'available') : ?>
                            <a href="/index.php?controller=locker&action=assign&id=<?php echo htmlspecialchars($lockerId); ?>"
                               class="btn btn-sm btn-primary">Asignar</a>
                        <?php endif; ?>

                        <?php if ($locker['status'] === 'occupied') : ?>
                            <form method="POST" action="/index.php?controller=locker&action=release" class="inline-form"
                                  onsubmit="return confirm('¿Liberar este casillero?')">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($lockerId); ?>">
                                <button type="submit" class="btn btn-sm btn-warning">Liberar</button>
                            </form>
                        <?php else : ?>
                            <form method="POST" action="/index.php?controller=locker&action=delete" class="inline-form"
                                  onsubmit="return confirm('¿Está seguro de eliminar este casillero?')">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($lockerId); ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
