# 28 — Static Analysis with PHPStan

> Professional Application Engineering Edition 2027 · PHP 8.5–8.6; PHPStan >=2.3.6

## Learning outcomes

ใช้ static analysis ตรวจ type contracts ก่อน runtime และไม่ใช้การ ignore error แทนการแก้ปัญหา

## แนวคิดและการออกแบบ

PHPStan วิเคราะห์โค้ดโดยไม่รัน ต่างจาก PHPUnit ที่ execute test cases. Native type ช่วย runtime validation; PHPDoc ใช้ list<T>, array shapes, generics และ callable signatures สำหรับข้อมูลที่ PHP type system ยังระบุละเอียดไม่ได้. Narrow mixed ด้วย is_string/is_int, instanceof หรือ validation; ไม่ cast ข้อมูลไม่รู้จักเพื่อปิด warning.

ติดตั้งจาก root ด้วย `composer install`; `composer analyse` ใช้ phpstan.neon (core level 6, phpVersion 80500). `vendor/bin/phpstan analyse -c phpstan-86.neon` ตรวจ labs 8.6 แยก config. PHPStan 2.3.6 ระบุการรองรับ partial application ใน release notes. สำหรับ codebase ใหญ่ เลื่อน level อย่างเป็นขั้นตอน; baseline เป็นรายการ technical debt มี owner/deadline ไม่ใช่การปิด warning ทั้งหมด.

Workflow: validate composer → install → audit → lint → PHPUnit → PHPStan → executable labs. Static analysis ไม่พิสูจน์ SQL authorization, race condition หรือ service behavior; ต้องใช้ integration/security tests ร่วมด้วย.

## Executable examples

### [28-types.php](../examples/core/28-types.php)

รันจาก root: `php examples/core/28-types.php` (ติดตั้ง Composer dependencies ก่อน)

```php
<?php
declare(strict_types=1);
// Narrow mixed data ก่อนส่งเข้า typed domain function
function employeeCode(mixed $input): string
{
    if (!is_string($input) || preg_match('/\AEMP-[0-9]{4}\z/', $input) !== 1) {
        throw new InvalidArgumentException('Invalid code');
    }
    return $input;
}
if (employeeCode('EMP-0001') !== 'EMP-0001') {
    throw new RuntimeException('Type contract failed.');
}
try {
    employeeCode(['unexpected']);
    throw new RuntimeException('Invalid input accepted.');
} catch (InvalidArgumentException) {
    echo "28: typed validation\n";
}
```

### ผลลัพธ์ที่คาดหวัง

```text
28: typed validation
```

## Security, failures and tests

ทดสอบ array/non-string, missing shape keys และ nullable return; ห้ามใช้ @phpstan-ignore แบบกว้างเพื่อทำ CI เขียว

## Production checklist

- [ ] ระบุ runtime/extension และ dependencies ที่ต้องใช้
- [ ] ตรวจ input, resource bounds และ error handling ที่ boundary
- [ ] ทดสอบ success/failure; ไม่ commit ข้อมูลจริงหรือ secrets
- [ ] รัน `composer check` บน 8.5/8.6 และตรวจเฉพาะ lab 8.6 บน 8.6
- [ ] ตรวจ deployment assumptions และ rollback ก่อน production

## Exercise

เพิ่ม PHPDoc shape ของ finding request; ตั้ง level 7 หรือ 8 แล้วแก้ error ทีละจุด; บันทึกผลที่เปรียบเทียบได้

## References (ตรวจสอบ baseline 29 ธันวาคม 2026)

- https://phpstan.org/user-guide/getting-started
- https://phpstan.org/config-reference
- https://github.com/phpstan/phpstan/releases
