# 24 — Advanced Streams and Exception Handling

> Professional Application Engineering Edition 2027 · PHP 8.5 core; structured stream errors ต้อง PHP 8.6

## Learning outcomes

ออกแบบ file/stream operations ที่ตรวจ failure อย่างชัดเจนและ cleanup ทุกเส้นทาง

## แนวคิดและการออกแบบ

PHP 8.5 stream functions หลายตัวคืน false และ emit warning; ตรวจ return value ก่อนอ่านหรือปิด. อย่า suppress warnings แล้วถือว่าสำเร็จ. ใช้ try/finally เพื่อคืน resources โดยไม่ return จาก finally.

PHP 8.6 เพิ่ม stream context option `stream.error_mode` รับ `StreamErrorMode::Error`, `Exception` หรือ `Silent`. Exception mode โยน StreamException เฉพาะ terminating errors; non-terminating errors ไม่โยน จึงยังต้องตรวจผลของ operation. `StreamException::getErrors(): array` ให้ StreamError objects ที่มี code (StreamErrorCode enum), message, wrapperName, severity, terminating. อย่าอาศัย numeric exception code เป็น stable API. `stream_last_errors()` อ่าน errors ที่เก็บตาม error_store policy; ไม่ตั้ง error_mode ด้วย stream_context_set_default().

Context แยกเป็นราย operation. แปลง error ที่ boundary เป็น domain/infrastructure error; log เฉพาะ error category และ correlation ID. ไม่เปิด path ที่ user ระบุโดยตรง, ไม่อ่าน wrapper ภายนอกที่ไม่ได้ allowlist, จำกัด file size และใช้ private directory. Atomic replacement อาศัย temp file ใน filesystem เดียวกัน; การ rename ไม่รับประกัน durability หลังไฟดับหากไม่ทำ sync.

## Executable examples

### [24-streams.php](../examples/core/24-streams.php)

รันจาก root: `php examples/core/24-streams.php` (ติดตั้ง Composer dependencies ก่อน)

```php
<?php
declare(strict_types=1);
$stream = fopen('php://temp/maxmemory:1048576', 'w+b');
if ($stream === false) { throw new RuntimeException('Open failed.'); }
try {
    if (fwrite($stream, 'safe') !== 4 || !rewind($stream)) {
        throw new RuntimeException('Write failed.');
    }
    if (stream_get_contents($stream, 4) !== 'safe') {
        throw new RuntimeException('Read failed.');
    }
    echo "24: safe read\n";
} finally {
    fclose($stream);
}
```

### [24-stream-errors.php](../examples/php86/24-stream-errors.php)

รันจาก root: `php examples/php86/24-stream-errors.php` (ติดตั้ง Composer dependencies ก่อน)

```php
<?php
declare(strict_types=1);

// บังคับ terminating error ใน path ที่แน่นอนว่าไม่มี โดยใช้ temp file เป็น parent
$parent = tempnam(sys_get_temp_dir(), 'php-course-');
if ($parent === false) { throw new RuntimeException('Temp creation failed.'); }
try {
    $context = stream_context_create(['stream' => ['error_mode' => StreamErrorMode::Exception]]);
    try {
        $file = fopen($parent . '/missing', 'rb', context: $context);
        if (is_resource($file)) { fclose($file); }
        throw new RuntimeException('Expected StreamException.');
    } catch (StreamException $failure) {
        if ($failure->getErrors() === []) { throw new RuntimeException('Expected structured errors.'); }
        // ไม่เปิดเผย path หรือ credentials ในข้อความที่ส่งให้ผู้ใช้
        echo "24: structured failure\n";
    }
} finally {
    unlink($parent);
}
```

### ผลลัพธ์ที่คาดหวัง

```text
24: safe read; 24: structured failure
```

## Security, failures and tests

จำลอง missing file, unreadable file, short write, disk full และ malformed CSV; อย่าเผย absolute paths ให้ client

## Production checklist

- [ ] ระบุ runtime/extension และ dependencies ที่ต้องใช้
- [ ] ตรวจ input, resource bounds และ error handling ที่ boundary
- [ ] ทดสอบ success/failure; ไม่ commit ข้อมูลจริงหรือ secrets
- [ ] รัน `composer check` บน 8.5/8.6 และตรวจเฉพาะ lab 8.6 บน 8.6
- [ ] ตรวจ deployment assumptions และ rollback ก่อน production

## Exercise

สร้าง safe import adapter ที่ตรวจ file size ก่อน stream; แยก error category สำหรับผู้ใช้และ log ภายใน

## References (ตรวจสอบ baseline 29 ธันวาคม 2026)

- https://www.php.net/manual/en/context.stream.php
- https://www.php.net/manual/en/stream.errors.handling.php
- https://www.php.net/manual/en/class.streamexception.php
