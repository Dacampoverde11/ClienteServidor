<?php

use PHPUnit\Framework\TestCase;

/**
 * Prueba el modelo Product contra SQLite en memoria con la misma estructura
 * lógica que database/schema.sql (PostgreSQL), incluidos los CHECK de stock.
 */
final class ProductModelTest extends TestCase
{
    private PDO $pdo;
    private Product $model;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->pdo->exec("CREATE TABLE products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            sku TEXT NOT NULL UNIQUE, name TEXT NOT NULL,
            category TEXT NOT NULL CHECK (category IN ('supplement', 'drink', 'apparel', 'accessory')),
            price NUMERIC NOT NULL CHECK (price >= 0),
            stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
            min_stock INTEGER NOT NULL DEFAULT 5 CHECK (min_stock >= 0),
            status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
            created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
        $this->model = new Product($this->pdo);
    }

    private function productData(array $overrides = []): array
    {
        return array_merge([
            'sku' => 'sup-001',
            'name' => 'Proteína Whey',
            'category' => 'supplement',
            'price' => '45.00',
            'stock' => '12',
            'min_stock' => '5',
            'status' => 'active',
        ], $overrides);
    }

    public function testCreateAndGetByIdStoresSkuUppercase(): void
    {
        $id = $this->model->create($this->productData());

        $product = $this->model->getById($id);

        $this->assertSame('SUP-001', $product['sku']);
        $this->assertSame('Proteína Whey', $product['name']);
        $this->assertSame(12, (int) $product['stock']);
        $this->assertSame(5, (int) $product['min_stock']);
    }

    public function testGetByIdReturnsFalseWhenMissing(): void
    {
        $this->assertFalse($this->model->getById(999));
    }

    public function testGetAllOrdersByName(): void
    {
        $this->model->create($this->productData(['sku' => 'A1', 'name' => 'Toalla']));
        $this->model->create($this->productData(['sku' => 'A2', 'name' => 'Creatina']));

        $this->assertSame(['Creatina', 'Toalla'], array_column($this->model->getAll(), 'name'));
    }

    public function testCreateRejectsDuplicateSku(): void
    {
        $this->model->create($this->productData());

        $this->expectException(PDOException::class);
        $this->model->create($this->productData(['sku' => 'SUP-001', 'name' => 'Otro']));
    }

    public function testUpdateChangesFieldsButNotStock(): void
    {
        $id = $this->model->create($this->productData());

        $ok = $this->model->update($id, $this->productData([
            'sku' => 'sup-009',
            'price' => '50.25',
            'stock' => '999',
            'min_stock' => '2',
            'status' => 'inactive',
        ]));

        $product = $this->model->getById($id);
        $this->assertTrue($ok);
        $this->assertSame('SUP-009', $product['sku']);
        $this->assertSame(50.25, (float) $product['price']);
        $this->assertSame(2, (int) $product['min_stock']);
        $this->assertSame('inactive', $product['status']);
        $this->assertSame(12, (int) $product['stock'], 'editar no debe modificar el stock');
    }

    public function testUpdateReturnsFalseWhenMissing(): void
    {
        $this->assertFalse($this->model->update(999, $this->productData()));
    }

    public function testDelete(): void
    {
        $id = $this->model->create($this->productData());

        $this->assertTrue($this->model->delete($id));
        $this->assertFalse($this->model->delete($id));
    }

    public function testSkuExistsIsCaseInsensitiveAndSupportsExclusion(): void
    {
        $id = $this->model->create($this->productData());

        $this->assertTrue($this->model->skuExists('sup-001'));
        $this->assertTrue($this->model->skuExists('SUP-001'));
        $this->assertFalse($this->model->skuExists('sup-001', $id));
        $this->assertFalse($this->model->skuExists('SUP-002'));
    }

    public function testAdjustStockAddsAndSubtracts(): void
    {
        $id = $this->model->create($this->productData(['stock' => '10']));

        $this->assertTrue($this->model->adjustStock($id, 5));
        $this->assertTrue($this->model->adjustStock($id, -15));

        $this->assertSame(0, (int) $this->model->getById($id)['stock']);
    }

    public function testAdjustStockRefusesToGoNegative(): void
    {
        $id = $this->model->create($this->productData(['stock' => '3']));

        $this->assertFalse($this->model->adjustStock($id, -4));

        $this->assertSame(3, (int) $this->model->getById($id)['stock']);
    }

    public function testAdjustStockReturnsFalseWhenMissing(): void
    {
        $this->assertFalse($this->model->adjustStock(999, 5));
    }

    public function testStatsOnEmptyTable(): void
    {
        $this->assertSame(['total' => 0, 'low_stock' => 0, 'inventory_value' => 0.0], $this->model->stats());
    }

    public function testStatsCountsLowStockOnlyForActiveAndSumsInventoryValue(): void
    {
        // 45.00 * 12 = 540.00 (stock suficiente)
        $this->model->create($this->productData());
        // 30.00 * 5 = 150.00 (stock = mínimo → bajo)
        $this->model->create($this->productData(['sku' => 'SUP-002', 'price' => '30.00', 'stock' => '5']));
        // 12.00 * 0 = 0 (agotado → bajo)
        $this->model->create($this->productData(['sku' => 'ACC-001', 'price' => '12.00', 'stock' => '0']));
        // 1.50 * 2 = 3.00 (bajo pero inactivo → no cuenta)
        $this->model->create($this->productData([
            'sku' => 'BEB-001',
            'price' => '1.50',
            'stock' => '2',
            'status' => 'inactive',
        ]));

        $this->assertSame(
            ['total' => 4, 'low_stock' => 2, 'inventory_value' => 693.0],
            $this->model->stats()
        );
    }
}
