<?php

/**
 * Vista: Inventario de Productos de la tienda
 *
 * CLIENTE: se renderiza en el navegador con los datos que envió el SERVIDOR.
 * Eliminar se envía por POST con el token CSRF.
 *
 * Variables del controlador: $products, $stats, $csrfToken
 */

require_once __DIR__ . '/../layouts/header.php';

$categoryLabels = ['supplement' => 'Suplemento', 'drink' => 'Bebida', 'apparel' => 'Ropa', 'accessory' => 'Accesorio'];
$statusLabels = ['active' => 'Activo', 'inactive' => 'Inactivo'];
$statusBadges = ['active' => 'success', 'inactive' => 'warning'];
?>

<h2>Productos de la Tienda</h2>

<div class="stats">
    <div class="stat-card">
        <span class="stat-number"><?php echo htmlspecialchars((string) $stats['total']); ?></span>
        <span class="stat-label">Productos</span>
    </div>
    <div class="stat-card">
        <span class="stat-number"><?php echo htmlspecialchars((string) $stats['low_stock']); ?></span>
        <span class="stat-label">Con stock bajo</span>
    </div>
    <div class="stat-card">
        <span class="stat-number">$<?php echo htmlspecialchars(number_format($stats['inventory_value'], 2)); ?></span>
        <span class="stat-label">Valor del inventario</span>
    </div>
</div>

<div class="actions">
    <a href="/index.php?controller=product&action=create" class="btn btn-primary">➕ Nuevo Producto</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>SKU</th>
            <th>Producto</th>
            <th>Categoría</th>
            <th>Precio</th>
            <th>Stock</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($products)) : ?>
            <tr>
                <td colspan="7" class="text-center">No hay productos registrados</td>
            </tr>
        <?php else : ?>
            <?php foreach ($products as $product) : ?>
                <?php
                $productId = (string) $product['id'];
                $stock = (int) $product['stock'];
                $isLowStock = $stock <= (int) $product['min_stock'];
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($product['sku']); ?></td>
                    <td><strong><?php echo htmlspecialchars($product['name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($categoryLabels[$product['category']] ?? $product['category']); ?></td>
                    <td>$<?php echo htmlspecialchars(number_format((float) $product['price'], 2)); ?></td>
                    <td>
                        <?php echo htmlspecialchars((string) $stock); ?>
                        <?php if ($stock === 0) : ?>
                            <span class="badge badge-danger">Agotado</span>
                        <?php elseif ($isLowStock) : ?>
                            <span class="badge badge-danger">Stock bajo</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge badge-<?php echo htmlspecialchars($statusBadges[$product['status']] ?? 'warning'); ?>">
                            <?php echo htmlspecialchars($statusLabels[$product['status']] ?? $product['status']); ?>
                        </span>
                    </td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=product&action=stock&id=<?php echo htmlspecialchars($productId); ?>"
                           class="btn btn-sm btn-warning">Stock</a>
                        <a href="/index.php?controller=product&action=edit&id=<?php echo htmlspecialchars($productId); ?>"
                           class="btn btn-sm btn-secondary">Editar</a>
                        <form method="POST" action="/index.php?controller=product&action=delete" class="inline-form"
                              onsubmit="return confirm('¿Está seguro de eliminar este producto?')">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($productId); ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
