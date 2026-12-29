<?php
declare(strict_types=1);
// วัด elapsed time ด้วย monotonic clock; ไม่ตั้ง assertion ความเร็วที่ผันผวน
$start = hrtime(true);
$total = 0;
for ($i = 1; $i <= 1000; $i++) { $total += $i; }
$elapsed = hrtime(true) - $start;
if ($total !== 500500 || $elapsed < 0) {
    throw new RuntimeException('Benchmark correctness failed.');
}
echo "25: checksum 500500\n";
