<?php
declare(strict_types=1);
require __DIR__ . '/../../vendor/autoload.php';

use App\Engineering\Deadline;

// เปลี่ยนนาฬิกาแบบ deterministic เพื่อให้ CI ไม่ขึ้นกับเวลาจริง
$now = 0;
$budget = new Deadline(250, static function () use (&$now): int { return $now; });
$now = 100_000_000;
if ($budget->remainingNanoseconds() !== 150_000_000) {
    throw new RuntimeException('Deadline mismatch.');
}
echo "22: 150 ms remaining\n";
