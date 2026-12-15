<?php

/**
 * Controlador de Productos (Módulo Productos de la tienda del gimnasio)
 *
 * Flujo Cliente-Servidor:
 * 1. CLIENTE envía GET/POST → public/index.php?controller=product&action=...
 * 2. SERVIDOR (este controlador) valida método HTTP, token CSRF y datos
 * 3. MODELO Product ejecuta consultas preparadas en PostgreSQL
 * 4. SERVIDOR responde con la vista o un redirect (patrón PRG)
 *
 * El stock solo se fija al crear; después cambia exclusivamente mediante
 * movimientos de entrada/salida (acciones stock y stockStore).
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../helpers/ProductValidator.php';

class ProductController extends BaseController
{
    private const FIELDS = ['sku', 'name', 'category', 'price', 'min_stock', 'status'];
    private const CREATE_FIELDS = ['sku', 'name', 'category', 'price', 'stock', 'min_stock', 'status'];
    private const MOVEMENT_FIELDS = ['type', 'quantity'];
    private const DUPLICATE_SKU = 'Ya existe un producto con ese SKU';

    private Product $productModel;

    public function __construct()
    {
        parent::__construct('product', 'products');
        $this->productModel = new Product();
    }

    /**
     * GET: inventario con resumen (total, stock bajo, valor del inventario).
     */
    public function index(): void
    {
        $this->render('index.php', [
            'products' => $this->productModel->getAll(),
            'stats' => $this->productModel->stats(),
        ]);
    }

    /**
     * GET: formulario de nuevo producto.
     */
    public function create(): void
    {
        $this->renderForm('create.php', $this->defaults(), [], true);
    }

    /**
     * POST: crea un producto con su stock inicial.
     */
    public function store(): void
    {
        $this->requireValidPost();
        $input = $this->pickStrings($_POST, self::CREATE_FIELDS);
        $errors = $this->validate($input, true, null);

        if (empty($errors)) {
            try {
                $this->productModel->create($input);
                $this->redirect('index&success=created');
            } catch (PDOException $e) {
                $errors = $this->uniqueViolationErrors($e, 'sku', self::DUPLICATE_SKU);
            }
        }
        $this->renderForm('create.php', $input, $errors, true);
    }

    /**
     * GET: formulario de edición (sin campo de stock).
     */
    public function edit(): void
    {
        $this->renderForm('edit.php', $this->findOrRedirect($_GET['id'] ?? null), [], false);
    }

    /**
     * POST: actualiza un producto; el stock se ignora aunque el CLIENTE lo envíe.
     */
    public function update(): void
    {
        $this->requireValidPost();
        $product = $this->findOrRedirect($_POST['id'] ?? null);
        $id = (int) $product['id'];
        $input = $this->pickStrings($_POST, self::FIELDS);
        $errors = $this->validate($input, false, $id);

        if (empty($errors)) {
            try {
                $updated = $this->productModel->update($id, $input);
                $this->redirect($updated ? 'index&success=updated' : 'index&error=not_found');
            } catch (PDOException $e) {
                $errors = $this->uniqueViolationErrors($e, 'sku', self::DUPLICATE_SKU);
            }
        }
        $this->renderForm('edit.php', ['id' => $id, 'stock' => $product['stock']] + $input, $errors, false);
    }

    /**
     * POST: elimina un producto.
     */
    public function delete(): void
    {
        $this->requireValidPost();
        $product = $this->findOrRedirect($_POST['id'] ?? null);
        $deleted = $this->productModel->delete((int) $product['id']);
        $this->redirect($deleted ? 'index&success=deleted' : 'index&error=delete_failed');
    }

    /**
     * GET: formulario de movimiento de stock de un producto.
     */
    public function stock(): void
    {
        $product = $this->findOrRedirect($_GET['id'] ?? null);
        $this->renderStock($product, ['type' => 'in', 'quantity' => ''], []);
    }

    /**
     * POST: registra una entrada o salida de stock de forma atómica.
     */
    public function stockStore(): void
    {
        $this->requireValidPost();
        $product = $this->findOrRedirect($_POST['id'] ?? null);
        $id = (int) $product['id'];
        $input = $this->pickStrings($_POST, self::MOVEMENT_FIELDS);
        $errors = ProductValidator::validateMovement($input);

        if (empty($errors)) {
            $quantity = (int) $input['quantity'];
            $delta = $input['type'] === 'out' ? -$quantity : $quantity;
            if ($this->productModel->adjustStock($id, $delta)) {
                $this->redirect('index&success=stock_updated');
            }
            // Stock insuficiente: se relee el producto para mostrar el stock real
            $product = $this->findOrRedirect($id);
            $errors['quantity'] = 'Stock insuficiente (disponible: ' . (int) $product['stock'] . ')';
        }
        $this->renderStock($product, $input, $errors);
    }

    /**
     * @param array<string, string> $input
     * @return array<string, string>
     */
    private function validate(array $input, bool $isNew, ?int $excludeId): array
    {
        $errors = ProductValidator::validateProduct($input, $isNew);
        if (!isset($errors['sku']) && $this->productModel->skuExists($input['sku'], $excludeId)) {
            $errors['sku'] = self::DUPLICATE_SKU;
        }
        return $errors;
    }

    /**
     * @param mixed $rawId
     * @return array<string, mixed>
     */
    private function findOrRedirect($rawId): array
    {
        $product = $this->productModel->getById($this->requireId($rawId));
        if ($product === false) {
            $this->redirect('index&error=not_found');
        }
        return $product;
    }

    /**
     * @param array<string, mixed> $product
     * @param array<string, string> $errors
     */
    private function renderForm(string $view, array $product, array $errors, bool $isNew): void
    {
        $this->render($view, [
            'product' => $product,
            'errors' => $errors,
            'isNew' => $isNew,
            'categories' => ProductValidator::CATEGORIES,
            'statuses' => ProductValidator::STATUSES,
        ]);
    }

    /**
     * @param array<string, mixed> $product
     * @param array<string, string> $movement
     * @param array<string, string> $errors
     */
    private function renderStock(array $product, array $movement, array $errors): void
    {
        $this->render('stock.php', [
            'product' => $product,
            'movement' => $movement,
            'errors' => $errors,
            'movements' => ProductValidator::MOVEMENTS,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function defaults(): array
    {
        return [
            'sku' => '',
            'name' => '',
            'category' => 'supplement',
            'price' => '0.00',
            'stock' => '0',
            'min_stock' => '5',
            'status' => 'active',
        ];
    }
}
