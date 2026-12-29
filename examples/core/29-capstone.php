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
