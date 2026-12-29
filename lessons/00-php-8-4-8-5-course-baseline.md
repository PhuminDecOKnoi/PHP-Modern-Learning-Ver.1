# 00 — PHP 8.5–8.6 Course Baseline

> **2027 Edition:** PHP 8.5–8.6 · ตรวจสอบ baseline 29 ธันวาคม 2026 · ตัวอย่างที่พึ่งบริการเสริมต้องติดตั้งและทดสอบแยก

## บทนำ

บทนี้กำหนด environment กลางของหลักสูตร เพื่อให้ตัวอย่างโค้ด การติดตั้ง Composer และการทดสอบทำงานสอดคล้องกันทั้งเครื่องผู้เรียนและ GitHub Actions

หลักสูตรรุ่นนี้ใช้:

```text
Primary: PHP 8.6
Minimum: PHP 8.5
Testing: PHPUnit 13.5+
Static analysis: PHPStan 2.3.6+
Dependency manager: Composer 2
Database examples: PDO + MySQL 8.0+
```

## เป้าหมายการเรียนรู้

เมื่อจบบทนี้ ผู้เรียนควรสามารถ:

- ตรวจสอบ PHP และ Composer ในเครื่องได้
- เข้าใจความต่างระหว่าง major, minor และ patch version
- เลือก stable release แทน preview release สำหรับ production
- เข้าใจเหตุผลของ Composer version constraint
- เตรียม extension ที่จำเป็นสำหรับบทเรียนถัดไป

## 1. ตรวจสอบ PHP

```bash
php -v
```

ตัวอย่างผลลัพธ์:

```text
PHP 8.6.x (cli)
```

ตรวจ extension:

```bash
php -m
```

extension ที่ใช้บ่อยในหลักสูตร:

```text
json
mbstring
openssl
pdo
pdo_mysql
```

> ชื่อ extension และวิธีติดตั้งอาจต่างกันตามระบบปฏิบัติการและผู้ให้บริการ hosting

## 2. ตรวจสอบ Composer

```bash
composer --version
```

หลักสูตรใช้ Composer 2 และกำหนด dependency แบบ project-local เพื่อให้สมาชิกทีมติดตั้งเวอร์ชันเดียวกันจาก `composer.json`

## 3. Semantic Versioning แบบเข้าใจง่าย

ตัวอย่าง `8.6.1`:

| ส่วน | ความหมาย |
|---|---|
| `8` | Major version |
| `6` | Minor version |
| `1` | Patch release |

การเรียนสามารถอ้างอิง PHP 8.6 แต่ production ควรใช้ patch release ล่าสุดของ branch ที่เลือก เสมอ

## 4. Stable กับ Preview

รุ่น alpha, beta และ RC มีไว้ทดสอบ compatibility และแจ้ง bug ไม่ควรใช้กับระบบ production

```text
เหมาะสำหรับหลักสูตร: PHP 8.5.x และ PHP 8.6.x รุ่น stable
PHP 8.4: migration เท่านั้น; pre-release ของรุ่นอนาคตไม่ใช่ production baseline
```

## 5. Composer Constraint

ไฟล์ `composer.json` ของ repository กำหนด:

```json
{
  "require": {
    "php": "~8.5.0 || ~8.6.0"
  }
}
```

ความหมาย:

- `~8.5.0 || ~8.6.0` รับเฉพาะ patch releases ในสอง minor branches; ไม่รับ 8.7 โดยอัตโนมัติ

ตรวจ compatibility:

```bash
composer check-platform-reqs
```

## 6. Strict Types

ตัวอย่าง canonical เริ่มด้วย:

```php
<?php

declare(strict_types=1);

function calculateTotal(float $price, int $quantity): float
{
    return $price * $quantity;
}
```

`strict_types` ช่วยให้การส่ง scalar type ที่ไม่ตรงกันถูกตรวจอย่างเข้มขึ้นในไฟล์ที่ประกาศใช้งาน ลดพฤติกรรมแปลงชนิดแบบคาดเดายาก

## 7. Development กับ Production

### Development

```ini
display_errors=On
error_reporting=E_ALL
log_errors=On
```

### Production

```ini
display_errors=Off
error_reporting=E_ALL
log_errors=On
```

Production ต้อง log รายละเอียดภายใน แต่ไม่ควรแสดง stack trace, database credentials หรือ path ภายในระบบต่อผู้ใช้

## 8. Checklist ก่อนเริ่ม

- [ ] `php -v` แสดง PHP 8.5 หรือ 8.6
- [ ] `composer --version` แสดง Composer 2
- [ ] มี `json`, `pdo` และ `pdo_mysql` สำหรับบทฐานข้อมูล
- [ ] รัน `composer install` สำเร็จ
- [ ] รัน `composer validate --strict` สำเร็จ
- [ ] แยกโค้ดเฉพาะ PHP 8.6 ออกจาก PHP 8.5 ได้

## สรุป

Version baseline ไม่ใช่เพียงข้อมูลประกอบ แต่เป็นส่วนหนึ่งของ software governance เพราะช่วยควบคุม compatibility, security updates, dependency resolution และความสม่ำเสมอของทีมพัฒนา

## References

- https://www.php.net/
- https://www.php.net/supported-versions.php
- https://getcomposer.org/doc/
- https://phpunit.de/supported-versions.html


## Professional review 2027 — Runtime matrix

ตรวจ php -v และ composer check-platform-reqs ทั้ง CLI/FPM; 8.6-only แยกไฟล์ ไม่ใช้ if guard ครอบ syntax ใหม่

**Lab / regression:** ทดลองเปลี่ยน runtime 8.5 → 8.6 แล้วรัน composer check

**ต่อยอด:** [บท 20](./20-modern-php-86-language-features.md) · [Version policy](../docs/version-policy.md) · [PHP 8.6 migration](https://www.php.net/manual/en/migration86.php)
