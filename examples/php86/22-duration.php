<?php
declare(strict_types=1);

// Duration คือช่วงเวลาคงที่ ไม่ใช่ DateInterval แบบปฏิทิน
$duration = Time\Duration::fromMilliseconds(250)->add(Time\Duration::fromSeconds(1));
if ($duration->seconds !== 1 || $duration->nanoseconds !== 250_000_000 || $duration->negative) {
    throw new RuntimeException('Duration mismatch.');
}
echo "22: 1.250 seconds\n";
