<?php

/**
 * Vista: Control de Accesos
 *
 * CLIENTE: se renderiza en el navegador con los datos que envió el SERVIDOR.
 * El filtro por fecha viaja por GET; registrar salida se envía por POST con
 * el token CSRF.
 *
 * Variables del controlador: $date, $logs, $inside, $stats, $reasons, $csrfToken
 */

require_once __DIR__ . '/../layouts/header.php';

$statCards = ['granted' => 'Ingresos concedidos', 'denied' => 'Intentos rechazados', 'inside' => 'Personas dentro'];
$resultLabels = ['granted' => 'Concedido', 'denied' => 'Rechazado'];
$resultBadges = ['granted' => 'success', 'denied' => 'danger'];
?>

<h2>Control de Accesos</h2>

<div class="stats">
    <?php foreach ($statCards as $statKey => $statLabel) : ?>
        <div class="stat-card">
            <span class="stat-number"><?php echo htmlspecialchars((string) $stats[$statKey]); ?></span>
            <span class="stat-label"><?php echo htmlspecialchars($statLabel); ?></span>
        </div>
    <?php endforeach; ?>
</div>

<div class="actions">
    <a href="/index.php?controller=access&action=create" class="btn btn-primary">➕ Registrar Ingreso</a>
</div>

<h3>Personas dentro del gimnasio</h3>

<table class="table">
    <thead>
        <tr>
            <th>Miembro</th>
            <th>Ingreso</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($inside)) : ?>
            <tr>
                <td colspan="3" class="text-center">No hay personas dentro</td>
            </tr>
        <?php else : ?>
            <?php foreach ($inside as $entry) : ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($entry['member_name']); ?></strong></td>
                    <td><?php echo htmlspecialchars((string) $entry['check_in']); ?></td>
                    <td class="actions-cell">
                        <form method="POST" action="/index.php?controller=access&action=checkout" class="inline-form"
                              onsubmit="return confirm('¿Registrar la salida de este miembro?')">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $entry['id']); ?>">
                            <button type="submit" class="btn btn-sm btn-warning">Registrar salida</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<h3>Bitácora del día</h3>

<form method="GET" action="/index.php" class="inline-form">
    <input type="hidden" name="controller" value="access">
    <input type="hidden" name="action" value="index">
    <label for="date">Fecha</label>
    <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($date); ?>">
    <button type="submit" class="btn btn-sm btn-secondary">Filtrar</button>
</form>

<table class="table">
    <thead>
        <tr>
            <th>Miembro</th>
            <th>Ingreso</th>
            <th>Salida</th>
            <th>Resultado</th>
            <th>Motivo</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($logs)) : ?>
            <tr>
                <td colspan="5" class="text-center">No hay registros para esta fecha</td>
            </tr>
        <?php else : ?>
            <?php foreach ($logs as $log) : ?>
                <tr>
                    <td>
                        <strong><?php echo htmlspecialchars($log['member_name']); ?></strong><br>
                        <span class="hint"><?php echo htmlspecialchars($log['member_email']); ?></span>
                    </td>
                    <td><?php echo htmlspecialchars((string) $log['check_in']); ?></td>
                    <td><?php echo htmlspecialchars((string) ($log['check_out'] ?? '-')); ?></td>
                    <td>
                        <span class="badge badge-<?php echo htmlspecialchars($resultBadges[$log['result']] ?? 'info'); ?>">
                            <?php echo htmlspecialchars($resultLabels[$log['result']] ?? $log['result']); ?>
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars($log['denial_reason'] ?? '-'); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
