<?php

/**
 * Vista: Registrar Ingreso
 *
 * CLIENTE: selecciona el miembro y envía el intento al SERVIDOR por POST.
 * El SERVIDOR decide si el acceso se concede o se rechaza.
 *
 * Variables del controlador: $access, $errors, $members, $csrfToken
 */

require_once __DIR__ . '/../layouts/header.php';

$statusLabels = ['active' => 'Activo', 'inactive' => 'Inactivo', 'suspended' => 'Suspendido'];
?>

<h2>Registrar Ingreso</h2>

<form method="POST" action="/index.php?controller=access&action=store" class="form">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

    <div class="form-group">
        <label for="member_id">Miembro *</label>
        <select id="member_id" name="member_id" required>
            <option value="">-- Seleccione un miembro --</option>
            <?php foreach ($members as $member) : ?>
                <?php $memberId = (string) $member['id']; ?>
                <option value="<?php echo htmlspecialchars($memberId); ?>"
                    <?php echo htmlspecialchars(($access['member_id'] ?? '') === $memberId ? 'selected' : ''); ?>>
                    <?php echo htmlspecialchars($member['name'] . ' (' . ($statusLabels[$member['status']] ?? $member['status']) . ')'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="hint">Solo los miembros activos y sin un ingreso abierto obtienen acceso.</span>
        <?php if (isset($errors['member_id'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['member_id']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Registrar</button>
        <a href="/index.php?controller=access&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
