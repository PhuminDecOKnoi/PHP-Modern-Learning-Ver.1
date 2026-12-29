<?php
declare(strict_types=1);

namespace Tests\Engineering;

use App\Engineering\Deadline;
use App\Engineering\FindingService;
use DomainException;
use InvalidArgumentException;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

final class EngineeringTest extends TestCase
{
    public function testDeadlineUsesInjectedClock(): void
    {
        $now = 1000;
        $deadline = new Deadline(2, static function () use (&$now): int { return $now; });
        self::assertSame(2_000_000, $deadline->remainingNanoseconds());
        $now += 2_000_001;
        self::assertTrue($deadline->expired());
    }

    public function testDeadlineRejectsNegativeBudget(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Deadline(-1, static fn (): int => 0);
    }

    private function database(): PDO
    {
        return new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }

    public function testFindingAndAuditAreAtomic(): void
    {
        $pdo = $this->database();
        $service = new FindingService($pdo);
        $service->initialize();
        $service->create('auditor', 'F-0001', "Quote ' is data");
        self::assertSame(1, $service->countFindings());
        self::assertSame(1, (int) $pdo->query('SELECT COUNT(*) FROM audit_events')->fetchColumn());
        // บังคับ audit insert ให้ล้มเหลว: finding ต้อง rollback
        $pdo->exec('DROP TABLE audit_events');
        try {
            $service->create('auditor', 'F-0002', 'Must roll back');
            self::fail('Expected PDO exception');
        } catch (PDOException) {
            self::assertSame(1, $service->countFindings());
            self::assertFalse($pdo->inTransaction());
        }
    }

    public function testUnauthorizedRoleCannotWrite(): void
    {
        $service = new FindingService($this->database());
        $service->initialize();
        try {
            $service->create('viewer', 'F-0001', 'Denied');
            self::fail('Expected authorization failure');
        } catch (DomainException) {
            self::assertSame(0, $service->countFindings());
        }
    }

    public function testInvalidIdCannotWrite(): void
    {
        $service = new FindingService($this->database());
        $service->initialize();
        $this->expectException(InvalidArgumentException::class);
        $service->create('auditor', 'bad', 'Invalid');
    }

    public function testDuplicateFindingDoesNotDuplicateAudit(): void
    {
        $pdo = $this->database();
        $service = new FindingService($pdo);
        $service->initialize();
        $service->create('auditor', 'F-0001', 'First');
        try {
            $service->create('auditor', 'F-0001', 'Duplicate');
            self::fail('Expected duplicate key failure');
        } catch (PDOException) {
            self::assertSame(1, $service->countFindings());
            self::assertSame(1, (int) $pdo->query('SELECT COUNT(*) FROM audit_events')->fetchColumn());
        }
    }
}
