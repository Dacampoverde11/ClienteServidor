<?php

/**
 * Vista: Asignar Casillero a un Miembro
 *
 * CLIENTE: elige el miembro y el periodo; el SERVIDOR verifica que el
 * casillero siga disponible y que el miembro esté activo y sin casillero.
 * Variables: $locker, $members, $errors, $form, $csrfToken
 */

require_once __DIR__ . '/../layouts/header.php';

$selectedMember = (string) ($form['member_id'] ?? '');
?>

<h2>Asignar Casillero <?php echo htmlspecialchars((string) $locker['code']); ?></h2>
<p class="hint"><?php echo htmlspecialchars($locker['location'] . ' · $' . number_format((float) $locker['monthly_price'], 2) . '/mes'); ?></p>

<?php if (empty($members)) : ?>
    <div class="alert alert-error">No hay miembros activos sin casillero.</div>
    <a href="/index.php?controller=locker&action=index" class="btn btn-secondary">Volver</a>
<?php else : ?>
<form method="POST" action="/index.php?controller=locker&action=assignStore" class="form">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $locker['id']); ?>">

    <div class="form-group">
        <label for="member_id">Miembro *</label>
        <select id="member_id" name="member_id" required
                class="<?php echo htmlspecialchars(isset($errors['member_id']) ? 'error' : ''); ?>">
            <option value="">-- Seleccione --</option>
            <?php foreach ($members as $member) : ?>
                <option value="<?php echo htmlspecialchars((string) $member['id']); ?>"
                    <?php echo htmlspecialchars($selectedMember === (string) $member['id'] ? 'selected' : ''); ?>>
                    <?php echo htmlspecialchars($member['name'] . ' (' . $member['email'] . ')'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['member_id'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['member_id']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="assigned_date">Fecha de asignación *</label>
        <input type="date" id="assigned_date" name="assigned_date" required
               value="<?php echo htmlspecialchars((string) ($form['assigned_date'] ?? '')); ?>"
               class="<?php echo htmlspecialchars(isset($errors['assigned_date']) ? 'error' : ''); ?>">
        <?php if (isset($errors['assigned_date'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['assigned_date']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="expiration_date">Fecha de vencimiento *</label>
        <input type="date" id="expiration_date" name="expiration_date" required
               value="<?php echo htmlspecialchars((string) ($form['expiration_date'] ?? '')); ?>"
               class="<?php echo htmlspecialchars(isset($errors['expiration_date']) ? 'error' : ''); ?>">
        <?php if (isset($errors['expiration_date'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['expiration_date']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Asignar</button>
        <a href="/index.php?controller=locker&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
