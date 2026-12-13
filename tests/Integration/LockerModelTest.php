<?php

use PHPUnit\Framework\TestCase;

/**
 * Prueba el modelo Locker contra una BD SQLite en memoria con la misma
 * estructura lógica que database/schema.sql (PostgreSQL).
 */
final class LockerModelTest extends TestCase
{
    private PDO $pdo;
    private Locker $model;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->pdo->exec("CREATE TABLE members (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL, email TEXT NOT NULL UNIQUE,
            status TEXT DEFAULT 'active')");
        $this->pdo->exec("CREATE TABLE lockers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            code TEXT NOT NULL UNIQUE, location TEXT NOT NULL,
            size TEXT NOT NULL DEFAULT 'medium',
            monthly_price NUMERIC NOT NULL DEFAULT 0,
            status TEXT NOT NULL DEFAULT 'available',
            member_id INTEGER UNIQUE REFERENCES members(id),
            assigned_date TEXT, expiration_date TEXT, notes TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
        $this->pdo->exec("INSERT INTO members (name, email, status) VALUES
            ('Ana', 'ana@x.com', 'active'),
            ('Beto', 'beto@x.com', 'active'),
            ('Caro', 'caro@x.com', 'inactive')");

        $this->model = new Locker($this->pdo);
    }

    private function lockerData(array $overrides = []): array
    {
        return array_merge([
            'code' => 'A-01',
            'location' => 'Vestidor Mujeres',
            'size' => 'small',
            'monthly_price' => '4.50',
            'status' => 'available',
            'notes' => 'Cerca de duchas',
        ], $overrides);
    }

    private function assignment(int $memberId): array
    {
        return [
            'member_id' => $memberId,
            'assigned_date' => '2026-12-01',
            'expiration_date' => '2027-01-01',
        ];
    }

    public function testCreateAndGetById(): void
    {
        $id = $this->model->create($this->lockerData());

        $locker = $this->model->getById($id);

        $this->assertSame('A-01', $locker['code']);
        $this->assertSame('available', $locker['status']);
        $this->assertNull($locker['member_name']);
    }

    public function testGetByIdReturnsFalseWhenMissing(): void
    {
        $this->assertFalse($this->model->getById(999));
    }

    public function testCreateStoresEmptyNotesAsNull(): void
    {
        $id = $this->model->create($this->lockerData(['notes' => '']));

        $this->assertNull($this->model->getById($id)['notes']);
    }

    public function testGetAllOrdersByCodeAndIncludesMemberName(): void
    {
        $this->model->create($this->lockerData(['code' => 'B-01']));
        $idA = $this->model->create($this->lockerData(['code' => 'A-01']));
        $this->model->assign($idA, $this->assignment(1));

        $all = $this->model->getAll();

        $this->assertSame(['A-01', 'B-01'], array_column($all, 'code'));
        $this->assertSame('Ana', $all[0]['member_name']);
    }

    public function testUpdateChangesFields(): void
    {
        $id = $this->model->create($this->lockerData());

        $ok = $this->model->update($id, $this->lockerData(['location' => 'Zona VIP', 'status' => 'maintenance']));

        $locker = $this->model->getById($id);
        $this->assertTrue($ok);
        $this->assertSame('Zona VIP', $locker['location']);
        $this->assertSame('maintenance', $locker['status']);
    }

    public function testUpdateKeepsOccupiedStatusAndMember(): void
    {
        $id = $this->model->create($this->lockerData());
        $this->model->assign($id, $this->assignment(1));

        $this->model->update($id, $this->lockerData(['status' => 'available', 'size' => 'large']));

        $locker = $this->model->getById($id);
        $this->assertSame('occupied', $locker['status']);
        $this->assertSame(1, (int) $locker['member_id']);
        $this->assertSame('large', $locker['size']);
    }

    public function testCodeExistsWithAndWithoutExclusion(): void
    {
        $id = $this->model->create($this->lockerData());

        $this->assertTrue($this->model->codeExists('A-01'));
        $this->assertFalse($this->model->codeExists('A-01', $id));
        $this->assertFalse($this->model->codeExists('Z-99'));
    }

    public function testAssignOnlyWorksOnAvailableLocker(): void
    {
        $id = $this->model->create($this->lockerData());

        $this->assertTrue($this->model->assign($id, $this->assignment(1)));
        $this->assertFalse($this->model->assign($id, $this->assignment(2)));

        $locker = $this->model->getById($id);
        $this->assertSame('occupied', $locker['status']);
        $this->assertSame('2027-01-01', $locker['expiration_date']);
    }

    public function testAssignFailsForLockerInMaintenance(): void
    {
        $id = $this->model->create($this->lockerData(['status' => 'maintenance']));

        $this->assertFalse($this->model->assign($id, $this->assignment(1)));
    }

    public function testReleaseFreesLocker(): void
    {
        $id = $this->model->create($this->lockerData());
        $this->model->assign($id, $this->assignment(1));

        $this->assertTrue($this->model->release($id));

        $locker = $this->model->getById($id);
        $this->assertSame('available', $locker['status']);
        $this->assertNull($locker['member_id']);
        $this->assertNull($locker['expiration_date']);
    }

    public function testReleaseFailsWhenNotOccupied(): void
    {
        $id = $this->model->create($this->lockerData());

        $this->assertFalse($this->model->release($id));
    }

    public function testDeleteRefusesOccupiedLocker(): void
    {
        $id = $this->model->create($this->lockerData());
        $this->model->assign($id, $this->assignment(1));

        $this->assertFalse($this->model->delete($id));
        $this->model->release($id);
        $this->assertTrue($this->model->delete($id));
        $this->assertFalse($this->model->getById($id));
    }

    public function testMemberHasLocker(): void
    {
        $id = $this->model->create($this->lockerData());
        $this->model->assign($id, $this->assignment(2));

        $this->assertTrue($this->model->memberHasLocker(2));
        $this->assertFalse($this->model->memberHasLocker(1));
    }

    public function testAvailableMembersExcludesInactiveAndAssigned(): void
    {
        $id = $this->model->create($this->lockerData());
        $this->model->assign($id, $this->assignment(1));

        $members = $this->model->getMembersWithoutLocker();

        $this->assertSame(['Beto'], array_column($members, 'name'));
        $this->assertTrue($this->model->isEligibleMember(2));
        $this->assertFalse($this->model->isEligibleMember(1));
        $this->assertFalse($this->model->isEligibleMember(3));
        $this->assertFalse($this->model->isEligibleMember(99));
    }

    public function testCountByStatusIncludesAllStatuses(): void
    {
        $id = $this->model->create($this->lockerData());
        $this->model->create($this->lockerData(['code' => 'A-02']));
        $this->model->create($this->lockerData(['code' => 'A-03', 'status' => 'maintenance']));
        $this->model->assign($id, $this->assignment(1));

        $this->assertSame(
            ['available' => 1, 'occupied' => 1, 'maintenance' => 1],
            $this->model->countByStatus()
        );
    }
}
