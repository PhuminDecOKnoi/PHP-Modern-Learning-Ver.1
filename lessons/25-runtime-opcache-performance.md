# 25 — PHP Runtime, OPcache and Performance

> Professional Application Engineering Edition 2027 · PHP 8.5–8.6

## Learning outcomes

เข้าใจ CLI/FPM, OPcache, memory และ profiling; ใช้หลักฐานก่อนปรับ performance

## แนวคิดและการออกแบบ

| ชั้น | สิ่งที่ต้องวัด |
|---|---|
| Request | throughput, p50/p95/p99 latency, errors |
| Runtime | memory peak, worker RSS, GC, OPcache hit/usage |
| Database | query count, slow query, execution plan, lock wait |
| Network | DNS/connect/TLS/read duration |
| Worker | queue lag, retries, duplicate rate |

OPcache เก็บ compiled opcode; ไม่ใช่ result cache. CLI และ FPM อาจใช้ config ต่างกัน ตรวจ `php --ini`, `php -m`, และ deployment runtime. อย่าปิด timestamp validation หากไม่มี immutable deployment และ reset/restart strategy. JIT ไม่ได้ทำให้ I/O-bound API เร็วโดยอัตโนมัติ; benchmark workload จริง. อย่าเผย phpinfo() หรือ OPcache status สู่สาธารณะ.

ทำ warm-up และหลาย samples ด้วย input คงที่; รายงาน runtime, config, machine, distribution และ correctness. CI ตรวจ correctness ไม่ตั้ง performance SLA บน shared runners. ใช้ profiler/tracing บน staging และจำกัด overhead/PII. เปรียบเทียบก่อน/หลังการปรับ query หรือ algorithm ไม่ใช่เพียง microbenchmark.

## Executable examples

### [25-performance.php](../examples/core/25-performance.php)

รันจาก root: `php examples/core/25-performance.php` (ติดตั้ง Composer dependencies ก่อน)

```php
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
```

### ผลลัพธ์ที่คาดหวัง

```text
25: checksum 500500 (เวลาไม่กำหนดตายตัว)
```

## Security, failures and tests

ก่อนปรับ optimization ตรวจผลลัพธ์เท่ากัน, memory limit, cold/warm caches, concurrency และ rollback

## Production checklist

- [ ] ระบุ runtime/extension และ dependencies ที่ต้องใช้
- [ ] ตรวจ input, resource bounds และ error handling ที่ boundary
- [ ] ทดสอบ success/failure; ไม่ commit ข้อมูลจริงหรือ secrets
- [ ] รัน `composer check` บน 8.5/8.6 และตรวจเฉพาะ lab 8.6 บน 8.6
- [ ] ตรวจ deployment assumptions และ rollback ก่อน production

## Exercise

บันทึก median/p95 สำหรับการประมวลผล CSV แบบ array กับ generator; ระบุ input size และ peak memory

## References (ตรวจสอบ baseline 29 ธันวาคม 2026)

- https://www.php.net/manual/en/book.opcache.php
- https://www.php.net/manual/en/install.fpm.php
- https://www.php.net/manual/en/function.hrtime.php
