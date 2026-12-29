<?php
declare(strict_types=1);

namespace App\Engineering;

use DomainException;
use InvalidArgumentException;
use PDO;
use Throwable;

/** Capstone: transaction boundary ครอบ finding และ audit event ใน SQLite */
final readonly class FindingService
{
    public function __construct(private PDO $pdo) {}

    public function initialize(): void
    {
        // เฉพาะ lab; production ใช้ versioned migrations และ user สิทธิจำกัด
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS findings (id TEXT PRIMARY KEY, title TEXT NOT NULL)');
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS audit_events (finding_id TEXT NOT NULL, action TEXT NOT NULL)');
    }

    public function create(string $role, string $id, string $title): void
    {
        // Role ต้องมาจาก authenticated server context ไม่ใช่ request body
        if ($role !== 'auditor') {
            throw new DomainException('Forbidden');
        }
        if (preg_match('/\AF-[0-9]{4}\z/', $id) !== 1 || trim($title) === '' || strlen($title) > 240) {
            throw new InvalidArgumentException('Invalid finding.');
        }
        $this->pdo->beginTransaction();
        try {
            // Bind ข้อมูลผู้ใช้; ห้ามประกอบ SQL ด้วย string interpolation
            $insert = $this->pdo->prepare('INSERT INTO findings (id,title) VALUES (?,?)');
            if ($insert === false) { throw new \RuntimeException('Prepare failed.'); }
            $insert->execute([$id, $title]);
            $audit = $this->pdo->prepare('INSERT INTO audit_events (finding_id,action) VALUES (?,?)');
            if ($audit === false) { throw new \RuntimeException('Prepare failed.'); }
            $audit->execute([$id, 'created']);
            $this->pdo->commit();
        } catch (Throwable $failure) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $failure;
        }
    }

    public function countFindings(): int
    {
        $statement = $this->pdo->query('SELECT COUNT(*) FROM findings');
        if ($statement === false) {
            throw new \RuntimeException('Unable to read findings.');
        }
        return (int) $statement->fetchColumn();
    }
}
