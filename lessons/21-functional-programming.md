# 21 — Advanced Functional Programming

> Professional Application Engineering Edition 2027 · PHP 8.5 core; PHP 8.6 partial application

## Learning outcomes

แยก pure transformation ออกจาก side effect; ใช้ callable, closure, composition และ pipeline เพื่อประมวลผลข้อมูลอย่างคาดเดาได้

## แนวคิดและการออกแบบ

Pure function ให้ผลเดิมเมื่อ input เดิมและไม่แก้ state ภายนอก. Higher-order function รับหรือคืน callable. `array_map` ใช้แปลง, `array_filter` คัดเลือก (คง key เดิม), `array_reduce` รวมผล. สำหรับข้อมูลใหญ่ ใช้ Generator เพื่อหลีกเลี่ยง materialize ทั้งชุด; อย่าใช้ array pipeline ที่กิน RAM เกิน budget.

PHP 8.5 ใช้ first-class callable และ pipe operator |> เพื่อส่งค่าซ้ายให้ callable ฝั่งขวา. PHP 8.6 เพิ่ม partial application: ? แทนหนึ่ง argument ที่ต้องส่งเมื่อเรียก Closure; ... แทน arguments ที่ยังไม่ระบุ. ค่า argument ที่ผูกไว้ถูกประเมินตอนสร้าง Closure ต่างจาก body ของ arrow function ซึ่งประเมินตอนเรียก. หลีกเลี่ยง capture mutable state ที่ทำให้ retry ไม่ปลอดภัย. Partial application ไม่ใช้กับ new, nullsafe call หรือ argument unpacking.

สำหรับเงินควรเลือก integer minor units หรือ decimal library; tax/rounding policy ต้องแยกจาก arithmetic lab. Function pipeline ไม่ได้แทน authorization หรือ validation ที่ขอบระบบ.

## Executable examples

### [21-functional.php](../examples/core/21-functional.php)

รันจาก root: `php examples/core/21-functional.php` (ติดตั้ง Composer dependencies ก่อน)

```php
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
```

### [21-partial.php](../examples/php86/21-partial.php)

รันจาก root: `php examples/php86/21-partial.php` (ติดตั้ง Composer dependencies ก่อน)

```php
<?php
declare(strict_types=1);

// ใช้หน่วยสตางค์และจำนวนเต็ม หลีกเลี่ยง floating-point ในตัวอย่างเงิน
function applyFee(int $amount, int $fee): int
{
    return $amount + $fee;
}
$addServiceFee = applyFee(?, 25); // สร้าง Closure ยังไม่เรียก function
$result = 100 |> $addServiceFee;
if ($result !== 125 || $addServiceFee(0) !== 25) {
    throw new RuntimeException('Partial application regression.');
}
echo "21: 125 satang\n";
```

### ผลลัพธ์ที่คาดหวัง

```text
21: 15,25 (core); 21: 125 satang (8.6)
```

## Security, failures and tests

ทดสอบ empty list, negative value, duplicate key และ closure capture; จำกัด overflow ตามขอบเขต domain

## Production checklist

- [ ] ระบุ runtime/extension และ dependencies ที่ต้องใช้
- [ ] ตรวจ input, resource bounds และ error handling ที่ boundary
- [ ] ทดสอบ success/failure; ไม่ commit ข้อมูลจริงหรือ secrets
- [ ] รัน `composer check` บน 8.5/8.6 และตรวจเฉพาะ lab 8.6 บน 8.6
- [ ] ตรวจ deployment assumptions และ rollback ก่อน production

## Exercise

เขียน pure filter สำหรับ audit findings แล้วแยก writer ที่ทำ database side effect; เปรียบเทียบ memory กับ generator

## References (ตรวจสอบ baseline 29 ธันวาคม 2026)

- https://www.php.net/manual/en/functions.partial-application.php
- https://www.php.net/manual/en/language.generators.overview.php
