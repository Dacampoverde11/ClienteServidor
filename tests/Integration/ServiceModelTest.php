<?php

use PHPUnit\Framework\TestCase;

/**
 * Prueba el modelo Service contra SQLite en memoria con la misma estructura
 * lógica que database/schema.sql (PostgreSQL).
 */
final class ServiceModelTest extends TestCase
{
    private Service $model;

    protected function setUp(): void
    {
        $pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec("CREATE TABLE services (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL UNIQUE, description TEXT,
            price NUMERIC NOT NULL, duration_minutes INTEGER NOT NULL,
            status TEXT NOT NULL DEFAULT 'active',
            created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
        $this->model = new Service($pdo);
    }

    private function serviceData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Sauna',
            'description' => 'Sesión de sauna',
            'price' => '8.00',
            'duration_minutes' => '30',
            'status' => 'active',
        ], $overrides);
    }

    public function testCreateAndGetById(): void
    {
        $id = $this->model->create($this->serviceData());

        $service = $this->model->getById($id);

        $this->assertSame('Sauna', $service['name']);
        $this->assertSame(30, (int) $service['duration_minutes']);
    }

    public function testCreateStoresEmptyDescriptionAsNull(): void
    {
        $id = $this->model->create($this->serviceData(['description' => '']));

        $this->assertNull($this->model->getById($id)['description']);
    }

    public function testGetByIdReturnsFalseWhenMissing(): void
    {
        $this->assertFalse($this->model->getById(999));
    }

    public function testGetAllOrdersByName(): void
    {
        $this->model->create($this->serviceData(['name' => 'Yoga']));
        $this->model->create($this->serviceData(['name' => 'Masaje']));

        $this->assertSame(['Masaje', 'Yoga'], array_column($this->model->getAll(), 'name'));
    }

    public function testUpdateChangesFields(): void
    {
        $id = $this->model->create($this->serviceData());

        $ok = $this->model->update($id, $this->serviceData(['price' => '9.50', 'status' => 'inactive']));

        $service = $this->model->getById($id);
        $this->assertTrue($ok);
        $this->assertSame(9.5, (float) $service['price']);
        $this->assertSame('inactive', $service['status']);
    }

    public function testUpdateReturnsFalseWhenMissing(): void
    {
        $this->assertFalse($this->model->update(999, $this->serviceData()));
    }

    public function testDelete(): void
    {
        $id = $this->model->create($this->serviceData());

        $this->assertTrue($this->model->delete($id));
        $this->assertFalse($this->model->delete($id));
    }

    public function testNameExistsIsCaseInsensitiveAndSupportsExclusion(): void
    {
        $id = $this->model->create($this->serviceData());

        $this->assertTrue($this->model->nameExists('SAUNA'));
        $this->assertFalse($this->model->nameExists('Sauna', $id));
        $this->assertFalse($this->model->nameExists('Spa'));
    }

    public function testCountByStatusIncludesAllStatuses(): void
    {
        $this->model->create($this->serviceData());
        $this->model->create($this->serviceData(['name' => 'Spa', 'status' => 'inactive']));
        $this->model->create($this->serviceData(['name' => 'Box', 'status' => 'inactive']));

        $this->assertSame(['active' => 1, 'inactive' => 2], $this->model->countByStatus());
    }
}
