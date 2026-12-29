# 22 — Duration, Timeout and Performance Engineering

> Professional Application Engineering Edition 2027 · PHP 8.5 core; Time\Duration ต้อง PHP 8.6

## Learning outcomes

แยก elapsed time, wall-clock, absolute deadline และ per-operation timeout; ลด retry ที่เกินงบเวลา

## แนวคิดและการออกแบบ

| API | เหมาะกับ |
|---|---|
| hrtime(true) | monotonic time สำหรับวัด elapsed time; ระวัง integer/float ตาม platform |
| DateTimeImmutable / DateInterval | วันเวลาและปฏิทิน, timezone, DST |
| Time\Duration | fixed duration แบบ nanoseconds, immutable, PHP 8.6 |
| Deadline (ตัวอย่างของหลักสูตร) | เก็บ budget ที่เหลือสำหรับ retry |

`Time\Duration::fromMilliseconds(int $milliseconds): Time\Duration` สร้าง immutable value; `add(Duration $duration): Duration` คืน object ใหม่; `seconds`, `nanoseconds`, `negative` แยกค่ากับเครื่องหมาย. ไม่ใช้ + หรือ - กับ Duration. ระยะเวลาของหนึ่งวันตามปฏิทินอาจไม่เท่ากับ 24 ชั่วโมง.

Total budget = deadline - monotonic now. กำหนด connect timeout, read timeout และ total timeout โดยใช้ remaining budget; backoff ต้องไม่เกินเวลาที่เหลือ; retry เฉพาะข้อผิดพลาดชั่วคราวและงานที่ idempotent. Deadline ตัวอย่างรับ clock ที่คืน int nanoseconds และจำกัด 60 วินาทีเพื่อสาธิต ไม่ใช่ general scheduler. Production บน architecture 32-bit ต้องเลือก representation ที่ไม่ overflow.

หน่วยเวลาเป็น contract: อย่าส่ง milliseconds ให้ API ที่รับ seconds; timeout เป็นเพดานการรอ ไม่ใช่การรับประกันว่างานจะถูกยกเลิกทันที.

## Executable examples

### [22-deadline.php](../examples/core/22-deadline.php)

รันจาก root: `php examples/core/22-deadline.php` (ติดตั้ง Composer dependencies ก่อน)

```php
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
```

### [22-duration.php](../examples/php86/22-duration.php)

รันจาก root: `php examples/php86/22-duration.php` (ติดตั้ง Composer dependencies ก่อน)

```php
<?php
declare(strict_types=1);

// Duration คือช่วงเวลาคงที่ ไม่ใช่ DateInterval แบบปฏิทิน
$duration = Time\Duration::fromMilliseconds(250)->add(Time\Duration::fromSeconds(1));
if ($duration->seconds !== 1 || $duration->nanoseconds !== 250_000_000 || $duration->negative) {
    throw new RuntimeException('Duration mismatch.');
}
echo "22: 1.250 seconds\n";
```

### ผลลัพธ์ที่คาดหวัง

```text
22: 150 ms remaining; 22: 1.250 seconds
```

## Security, failures and tests

ทดสอบ budget=0, expired, negative budget; ไม่ sleep ใน unit test และไม่ assert latency ต่ำกว่าเลขคงที่บน shared CI

## Production checklist

- [ ] ระบุ runtime/extension และ dependencies ที่ต้องใช้
- [ ] ตรวจ input, resource bounds และ error handling ที่ boundary
- [ ] ทดสอบ success/failure; ไม่ commit ข้อมูลจริงหรือ secrets
- [ ] รัน `composer check` บน 8.5/8.6 และตรวจเฉพาะ lab 8.6 บน 8.6
- [ ] ตรวจ deployment assumptions และ rollback ก่อน production

## Exercise

เพิ่ม fake clock กับ retry adapter; บันทึก attempts, elapsed และ timeout reason โดยไม่เก็บ PII

## References (ตรวจสอบ baseline 29 ธันวาคม 2026)

- https://www.php.net/manual/en/class.time-duration.php
- https://www.php.net/manual/en/function.hrtime.php
