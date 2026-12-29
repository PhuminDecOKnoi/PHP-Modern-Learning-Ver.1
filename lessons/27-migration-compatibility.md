# 27 — PHP 8.6 Migration and Compatibility

> Professional Application Engineering Edition 2027 · PHP 8.5–8.6

## Learning outcomes

วาง migration plan จาก PHP 8.4/8.5 ด้วย behavior contracts, dependency audit, regression และ rollback

## แนวคิดและการออกแบบ

| Change ใน 8.6 | Action |
|---|---|
| trim/rtrim/ltrim เพิ่ม form feed ใน default charlist | หาก contract เดิมต้องคงไว้ ให้ส่ง charlist ชัดเจน |
| return ใน finally deprecated | cleanup ใน finally; return/throw นอก block |
| Nullable __debugInfo return type deprecated | คืน array ตาม contract |
| return value จาก constructor/destructor deprecated | ใช้ factory method; ไม่คืนค่าจาก constructor |
| ชื่อ class constant namespace deprecated | เปลี่ยนเป็น NAMESPACE_NAME |
| magic __isset materialization เปลี่ยนพฤติกรรม ??/empty | เพิ่ม regression test ให้ domain object |
| invalid array_filter mode/pathinfo flags เป็น ValueError | validate flags และทดสอบ failure |
| SplFileObject CSV methods deprecated | ใช้ fgetcsv()/fputcsv() บน stream พร้อม explicit escape |
| partial application เป็น syntax ใหม่ | แยกไฟล์ 8.6-only; runtime if ไม่ป้องกัน parse error |

ใช้ `composer why-not php 8.6.1`, `composer audit`, `composer check-platform-reqs`. ตรวจ PHP extensions, INI และ service dependencies; อย่าข้าม platform requirement. เริ่มจาก baseline tests ที่ผ่านบนรุ่นเดิม; ทดสอบ database snapshot และ backup restore; deploy แบบ canary พร้อม error budget. Regression code และ schema migration ต้องแยก rollback strategy เพราะย้อน schema อาจทำข้อมูลสูญหาย.

## Executable examples

### [27-compatibility.php](../examples/core/27-compatibility.php)

รันจาก root: `php examples/core/27-compatibility.php` (ติดตั้ง Composer dependencies ก่อน)

```php
<?php
declare(strict_types=1);
// ระบุ charlist เดิมเมื่อ contract ต้องรักษา form feed ข้าม runtime
$value = "\f report \f";
$normalized = trim($value, " \n\r\t\v\0");
if ($normalized !== $value) { throw new RuntimeException('Trim contract changed.'); }
echo "27: explicit trim contract\n";
```

### ผลลัพธ์ที่คาดหวัง

```text
27: explicit trim contract
```

## Security, failures and tests

ทดสอบ form feed, nullable values, invalid flags, magic properties, constructor and finally deprecation; ไม่ trim password หรือ signed payload

## Production checklist

- [ ] ระบุ runtime/extension และ dependencies ที่ต้องใช้
- [ ] ตรวจ input, resource bounds และ error handling ที่ boundary
- [ ] ทดสอบ success/failure; ไม่ commit ข้อมูลจริงหรือ secrets
- [ ] รัน `composer check` บน 8.5/8.6 และตรวจเฉพาะ lab 8.6 บน 8.6
- [ ] ตรวจ deployment assumptions และ rollback ก่อน production

## Exercise

ทำ migration inventory ของโปรเจกต์จริงและวาง checklist, owner, rollback trigger; ดู MIGRATION.md

## References (ตรวจสอบ baseline 29 ธันวาคม 2026)

- https://www.php.net/manual/en/migration86.incompatible.php
- https://www.php.net/manual/en/migration86.deprecated.php
- https://www.php.net/manual/en/migration85.php
