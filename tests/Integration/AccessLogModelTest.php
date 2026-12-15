<?php

use PHPUnit\Framework\TestCase;

/**
 * Prueba el modelo AccessLog contra SQLite en memoria con la misma estructura
 * lógica que database/schema.sql (PostgreSQL), incluido el índice único
 * parcial uq_access_open_per_member.
 */
final class AccessLogModelTest extends TestCase
{
    private const NOW = '2026-03-15 10:00:00';

    private PDO $pdo;
    private AccessLog $model;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->pdo->exec('PRAGMA foreign_keys = ON');
        $this->pdo->exec("CREATE TABLE members (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL, email TEXT NOT NULL UNIQUE, phone TEXT,
            status TEXT DEFAULT 'active' CHECK (status IN ('active', 'inactive', 'suspended')))");
        $this->pdo->exec("CREATE TABLE access_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
            check_in TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            check_out TEXT,
            result TEXT NOT NULL CHECK (result IN ('granted', 'denied')),
            denial_reason TEXT,
            CHECK ((result = 'granted' AND denial_reason IS NULL)
                OR (result = 'denied' AND denial_reason IS NOT NULL AND check_out IS NULL)),
            CHECK (check_out IS NULL OR check_out >= check_in))");
        $this->pdo->exec("CREATE UNIQUE INDEX uq_access_open_per_member
            ON access_logs (member_id) WHERE result = 'granted' AND check_out IS NULL");
        $this->model = new AccessLog($this->pdo);
    }

    private function member(string $name, string $status = 'active'): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO members (name, email, status) VALUES (:name, :email, :status)');
        $stmt->execute(['name' => $name, 'email' => strtolower($name) . '@gym.test', 'status' => $status]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return array<string, mixed>
     */
    private function lastLog(): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM access_logs ORDER BY id DESC LIMIT 1');
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function testActiveMemberIsGranted(): void
    {
        $id = $this->member('Ana');

        $outcome = $this->model->checkIn($id, self::NOW);

        $this->assertSame(['result' => 'granted', 'reason' => null], $outcome);
        $this->assertSame('granted', $this->lastLog()['result']);
        $this->assertNull($this->lastLog()['denial_reason']);
    }

    public function testInactiveMemberIsDeniedAndLogged(): void
    {
        $id = $this->member('Beto', 'inactive');

        $outcome = $this->model->checkIn($id, self::NOW);

        $this->assertSame(['result' => 'denied', 'reason' => 'inactive'], $outcome);
        $this->assertSame('Miembro inactivo', $this->lastLog()['denial_reason']);
    }

    public function testSuspendedMemberIsDeniedAndLogged(): void
    {
        $id = $this->member('Carla', 'suspended');

        $outcome = $this->model->checkIn($id, self::NOW);

        $this->assertSame(['result' => 'denied', 'reason' => 'suspended'], $outcome);
        $this->assertSame('Miembro suspendido', $this->lastLog()['denial_reason']);
    }

    public function testMemberAlreadyInsideIsDenied(): void
    {
        $id = $this->member('Dani');
        $this->model->checkIn($id, self::NOW);

        $outcome = $this->model->checkIn($id, '2026-03-15 10:05:00');

        $this->assertSame(['result' => 'denied', 'reason' => 'already_inside'], $outcome);
        $this->assertSame('Ya registra un ingreso sin salida', $this->lastLog()['denial_reason']);
        $this->assertCount(1, $this->model->getInside());
    }

    public function testPartialUniqueIndexBlocksSecondOpenGrantedRow(): void
    {
        $id = $this->member('Eva');
        $this->model->checkIn($id, self::NOW);

        $stmt = $this->pdo->prepare("INSERT INTO access_logs (member_id, check_in, result)
            VALUES (:member_id, '2026-03-15 11:00:00', 'granted')");

        $this->expectException(PDOException::class);
        $stmt->execute(['member_id' => $id]);
    }

    public function testUnknownMemberReturnsNullAndLogsNothing(): void
    {
        $this->assertNull($this->model->checkIn(999, self::NOW));
        $this->assertSame([], $this->model->getByDate('2026-03-15'));
    }

    public function testCheckOutClosesOpenAccessOnlyOnce(): void
    {
        $id = $this->member('Fede');
        $this->model->checkIn($id, self::NOW);
        $accessId = (int) $this->lastLog()['id'];

        $this->assertTrue($this->model->checkOut($accessId, '2026-03-15 11:30:00'));
        $this->assertFalse($this->model->checkOut($accessId, '2026-03-15 12:00:00'));
        $this->assertSame('2026-03-15 11:30:00', $this->lastLog()['check_out']);
        $this->assertSame([], $this->model->getInside());
    }

    public function testCheckOutRejectsDeniedAndMissingAccess(): void
    {
        $id = $this->member('Gabi', 'inactive');
        $this->model->checkIn($id, self::NOW);

        $this->assertFalse($this->model->checkOut((int) $this->lastLog()['id'], '2026-03-15 11:00:00'));
        $this->assertFalse($this->model->checkOut(999, '2026-03-15 11:00:00'));
    }

    public function testMemberCanReenterAfterCheckOut(): void
    {
        $id = $this->member('Hugo');
        $this->model->checkIn($id, self::NOW);
        $this->model->checkOut((int) $this->lastLog()['id'], '2026-03-15 11:00:00');

        $outcome = $this->model->checkIn($id, '2026-03-15 18:00:00');

        $this->assertSame('granted', $outcome['result']);
    }

    public function testGetByDateUsesHalfOpenDayRange(): void
    {
        $id = $this->member('Ines');
        $this->model->checkIn($id, '2026-03-14 23:59:59');
        $this->model->checkOut((int) $this->lastLog()['id'], '2026-03-15 00:30:00');
        $this->model->checkIn($id, '2026-03-15 00:00:00');
        $this->model->checkOut((int) $this->lastLog()['id'], '2026-03-15 01:00:00');
        $this->model->checkIn($id, '2026-03-15 23:59:59');
        $this->model->checkOut((int) $this->lastLog()['id'], '2026-03-16 00:10:00');
        $this->model->checkIn($id, '2026-03-16 00:00:00');

        $logs = $this->model->getByDate('2026-03-15');

        $this->assertSame(['2026-03-15 23:59:59', '2026-03-15 00:00:00'], array_column($logs, 'check_in'));
        $this->assertSame('Ines', $logs[0]['member_name']);
        $this->assertSame('ines@gym.test', $logs[0]['member_email']);
    }

    public function testDailyStatsCountsByResultAndPeopleInside(): void
    {
        $ana = $this->member('Ana');
        $beto = $this->member('Beto');
        $this->model->checkIn($ana, self::NOW);
        $this->model->checkIn($ana, '2026-03-15 10:01:00');
        $this->model->checkIn($this->member('Carla', 'suspended'), self::NOW);
        $this->model->checkIn($beto, '2026-03-14 09:00:00');

        $this->assertSame(['granted' => 1, 'denied' => 2, 'inside' => 2], $this->model->dailyStats('2026-03-15'));
        $this->assertSame(['granted' => 0, 'denied' => 0, 'inside' => 2], $this->model->dailyStats('2026-03-10'));
    }

    public function testGetInsideListsOpenGrantedAccessWithMemberName(): void
    {
        $ana = $this->member('Ana');
        $beto = $this->member('Beto');
        $this->model->checkIn($beto, '2026-03-15 09:00:00');
        $this->model->checkIn($ana, self::NOW);
        $this->model->checkIn($this->member('Carla', 'inactive'), self::NOW);

        $inside = $this->model->getInside();

        $this->assertSame(['Beto', 'Ana'], array_column($inside, 'member_name'));
    }

    public function testGetMembersOrderedByNameWithStatus(): void
    {
        $this->member('Zoe', 'suspended');
        $this->member('Ana');

        $members = $this->model->getMembers();

        $this->assertSame(['Ana', 'Zoe'], array_column($members, 'name'));
        $this->assertSame('suspended', $members[1]['status']);
    }
}
