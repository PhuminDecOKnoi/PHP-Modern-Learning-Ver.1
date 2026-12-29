<?php
declare(strict_types=1);
// PHP 8.5-compatible closure: กรองและแปลงข้อมูลโดยไม่แก้ input
$rows = [10, -2, 20];
$positive = array_filter($rows, static fn (int $n): bool => $n > 0);
$result = array_values(array_map(static fn (int $n): int => $n + 5, $positive));
if ($result !== [15, 25] || $rows !== [10, -2, 20]) {
    throw new RuntimeException('Unexpected transformation.');
}
echo "21: 15,25\n";
