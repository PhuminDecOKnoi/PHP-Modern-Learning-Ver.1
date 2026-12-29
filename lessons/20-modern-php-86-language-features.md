# 20 — Modern PHP 8.6 Language Features

> Professional Application Engineering Edition 2027 · PHP 8.6 เท่านั้น

## Learning outcomes

เรียนรู้ความแตกต่างระหว่าง feature ที่ parser ต้องเข้าใจตั้งแต่ compile time กับ built-in API ที่ตรวจ availability ได้ระหว่าง runtime และเลือกชนิดข้อมูลให้ตรงกับ domain

## แนวคิดและการออกแบบ

| Feature | ชนิด | การใช้งาน |
|---|---|---|
| readonly default | OOP property | กำหนดค่า immutable ตอนประกาศ; constructor เขียนทับไม่ได้ |
| clamp() | built-in function | จำกัดค่าที่อยู่ระหว่างขอบเขต โดยส่งชนิดเดียวกัน |
| SortDirection | built-in enum | domain API ที่รับทิศการเรียงแบบ type-safe |
| #[Override] บน constants | attribute | ตรวจตอน compile ว่ามี constant ต้นทาง |
| Partial application | language construct | สร้าง Closure ด้วย ? หรือ ... (บท 21) |

`clamp(mixed $value, mixed $min, mixed $max): mixed` คืนค่าเดิมหากอยู่ในช่วง ไม่แปลง type อัตโนมัติ; min > max หรือขอบเขต NAN ทำให้เกิด ValueError. อย่า clamp ข้อมูลที่ผิดกฎธุรกิจเพื่อซ่อน validation failure. SortDirection มี Ascending และ Descending; ใน PHP 8.6.0 ยังไม่มี built-in sorting function ที่รับ enum นี้โดยตรง. แปลงเป็นการเรียก sort/rsort ภายใน domain adapter.

Readonly ไม่ได้แปลว่า object ที่ถูกอ้างถึงข้างใน immutable ทั้งหมด; ใช้ immutable value object และหลีกเลี่ยงการเก็บ mutable service เป็น property ที่เข้าใจว่า read-only. PHP 8.5 ใช้ constructor promoted readonly property กับ default parameter แทน readonly default บน property.

## Executable examples

### [20-language.php](../examples/php86/20-language.php)

รันจาก root: `php examples/php86/20-language.php` (ติดตั้ง Composer dependencies ก่อน)

```php
<?php
declare(strict_types=1);

// PHP 8.6 เท่านั้น: readonly default นับเป็นการ initialize แล้ว
final class ReportLimits
{
    public readonly int $maxRows = 100;
}
$limits = new ReportLimits();
// ค่า input ผ่าน type validation แล้ว จึงจำกัดช่วงด้วย clamp
$rows = clamp(150, 1, $limits->maxRows);
/**
 * @param list<string> $names
 * @return list<string>
 */
function orderedNames(array $names, SortDirection $direction): array
{
    // enum นี้ยังไม่ถูกยอมรับโดย sort functions โดยตรง
    match ($direction) {
        SortDirection::Ascending => sort($names),
        SortDirection::Descending => rsort($names),
    };
    return $names;
}
$names = orderedNames(['B', 'A'], SortDirection::Ascending);
if (orderedNames(['B', 'A'], SortDirection::Descending) !== ['B', 'A']) {
    throw new RuntimeException('Descending sort failed.');
}
if ($rows !== 100 || $names !== ['A', 'B']) {
    throw new RuntimeException('Unexpected report limits.');
}
echo "20: 100 rows, A/B\n";
```

### ผลลัพธ์ที่คาดหวัง

```text
20: 100 rows, A/B
```

## Security, failures and tests

ส่ง min > max, ค่า input เป็น string, และลองกำหนด readonly property ซ้ำใน sandbox แยก; อย่ารวม syntax นี้ใน core 8.5

## Production checklist

- [ ] ระบุ runtime/extension และ dependencies ที่ต้องใช้
- [ ] ตรวจ input, resource bounds และ error handling ที่ boundary
- [ ] ทดสอบ success/failure; ไม่ commit ข้อมูลจริงหรือ secrets
- [ ] รัน `composer check` บน 8.5/8.6 และตรวจเฉพาะ lab 8.6 บน 8.6
- [ ] ตรวจ deployment assumptions และ rollback ก่อน production

## Exercise

สร้าง ReportOptions ที่ validate integer ก่อน clamp และเพิ่ม test ค่าต่ำสุด/สูงสุด; เขียน adapter ที่รองรับ SortDirection

## References (ตรวจสอบ baseline 29 ธันวาคม 2026)

- https://www.php.net/manual/en/migration86.new-features.php
- https://www.php.net/manual/en/function.clamp.php
- https://www.php.net/manual/en/enum.sortdirection.php
