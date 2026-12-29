# 29 — Enterprise Architecture and Capstone

> Professional Application Engineering Edition 2027 · PHP 8.5–8.6; PDO SQLite, Composer

## Learning outcomes

นำ language, database, validation, role authorization, audit และ automated tests มาประกอบเป็น application service ที่มี transaction boundary

## แนวคิดและการออกแบบ

Case: ระบบติดตาม audit findings (ข้อมูลสมมติเท่านั้น) สร้าง finding หนึ่งรายการพร้อม audit event โดยต้อง commit หรือ rollback พร้อมกัน. Layer: Presentation/Controller รับ input และ authentication → Application Service อนุญาต role และ orchestrate → Repository/Infrastructure ทำ SQL/PDO → Database.

Lab ตั้ง SQLite in-memory และใช้ `App\Engineering\FindingService` เพื่อสาธิต service + SQL adapter ขนาดเล็ก; ยังไม่ใช่ MVC web deployment. `create(string $role, string $id, string $title): void` รับ role จาก trusted server context แล้ว validate ID/title, prepare SQL, commit transaction. DomainException = unauthorized; InvalidArgumentException = invalid input; PDOException = infrastructure failure. Controller จริงต้อง map เป็น HTTP 403/422/409/500 ตามกรณีและไม่เปิดเผยข้อความ DB. Unique ID ป้องกัน duplicate rows แต่ไม่ใช่ idempotency protocol สมบูรณ์.

Production extension: แยก repository interface กับ PDO implementation, versioned schema migrations, tenant authorization ต่อ object, optimistic lock, actor/timestamp audit log, transactional outbox, encrypted backups, retention policy, rate limit, CSRF และ structured logs. แยก read model/pagination สำหรับ dashboard; ป้องกันข้อมูลส่วนบุคคลรั่วไหล. SQLite ไม่แทน MySQL production; รัน contract tests บน MySQL/PostgreSQL จริงก่อน deploy.

Acceptance criteria: unauthorized ไม่เขียน; invalid rejected; duplicate ไม่สร้าง audit ซ้ำ; audit insert fail ต้อง rollback finding; prepared SQL รองรับ quote; core matrix ผ่าน; migration review พร้อม rollback.

## Executable examples

### [29-capstone.php](../examples/core/29-capstone.php)

รันจาก root: `php examples/core/29-capstone.php` (ติดตั้ง Composer dependencies ก่อน)

```php
<?php
declare(strict_types=1);
require __DIR__ . '/../../vendor/autoload.php';

use App\Engineering\FindingService;

// ข้อมูลสมมติทั้งหมด; ไม่ต้องมี MySQL server สำหรับ lab
$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$service = new FindingService($pdo);
$service->initialize();
$service->create('auditor', 'F-0001', 'Example compliance finding');
if ($service->countFindings() !== 1) { throw new RuntimeException('Capstone check failed.'); }
echo "29: one finding created\n";
```

### ผลลัพธ์ที่คาดหวัง

```text
29: one finding created
```

## Security, failures and tests

รัน EngineeringTest: atomic success/rollback, unauthorized, invalid ID, duplicate; ห้ามใช้ real employee records; ทดสอบ tenant และ auth ก่อนเปิด web

## Production checklist

- [ ] ระบุ runtime/extension และ dependencies ที่ต้องใช้
- [ ] ตรวจ input, resource bounds และ error handling ที่ boundary
- [ ] ทดสอบ success/failure; ไม่ commit ข้อมูลจริงหรือ secrets
- [ ] รัน `composer check` บน 8.5/8.6 และตรวจเฉพาะ lab 8.6 บน 8.6
- [ ] ตรวจ deployment assumptions และ rollback ก่อน production

## Exercise

ขยายเป็น MVC + PDO/MySQL: Controller, Request DTO, service, repository, View; เพิ่ม REST endpoints, migrations, CI service และ threat model

## References (ตรวจสอบ baseline 29 ธันวาคม 2026)

- https://www.php.net/manual/en/book.pdo.php
- https://www.php.net/manual/en/pdo.transactions.php
- https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html
