# 23 — Scalable Network I/O and Polling

> Professional Application Engineering Edition 2027 · PHP 8.5 stream_select; PHP 8.6 Io\Poll

## Learning outcomes

ใช้ readiness polling เพื่อลด busy waiting และจัดการ partial read/write ของหลาย connections โดยไม่เปิด listener สาธารณะ

## แนวคิดและการออกแบบ

TCP เป็น byte stream ไม่ใช่ message queue; framing ต้องกำหนดเอง เช่น bounded length prefix. Readable ไม่ได้แปลว่า frame ครบ; writable ไม่ได้แปลว่าเขียนได้ทั้งหมด. กำหนด max frame, queue size และ backpressure.

PHP 8.5 ใช้ `stream_select(&$read, &$write, &$except, $seconds, $microseconds)` ซึ่งแก้ arrays ให้เหลือ streams ที่พร้อม; 0 = timeout, false = failure. สร้าง watch sets ใหม่ทุก iteration.

PHP 8.6 ใช้ built-in class `Io\Poll\Context` ซึ่งเก็บ watchers ระหว่าง waits. `add(Io\Poll\Handle $handle, array $events, mixed $data = null): Io\Poll\Watcher` ลงทะเบียน handle; `StreamPollHandle` เป็น global class สำหรับ stream ที่มี OS descriptor. `wait(?Time\Duration $timeout=null, ?int $maxEvents=null): array` คืน triggered watchers หรือ [] เมื่อหมดเวลา; ระบุ timeout เสมอเพื่อหลีกเลี่ยง indefinite wait. เลือก backend ตาม runtime; ไม่ใช่ทุก stream หรือ platform รองรับทุก backend.

Lab ใช้ UNIX socket pair ใน Linux CI; ไม่เชื่อม server ภายนอก. ใน production ต้องมี TLS, authorization, idle limit, cleanup และ overload control; อย่าอ่าน socket แบบ unbounded ใน event loop.

## Executable examples

### [23-select.php](../examples/core/23-select.php)

รันจาก root: `php examples/core/23-select.php` (ติดตั้ง Composer dependencies ก่อน)

```php
<?php
declare(strict_types=1);
// Linux/macOS local socket pair ไม่มี external listener
$pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
if ($pair === false) { throw new RuntimeException('Socket pair failed.'); }
[$reader, $writer] = $pair;
try {
    stream_set_blocking($reader, false);
    if (fwrite($writer, 'x') !== 1) { throw new RuntimeException('Write failed.'); }
    $read = [$reader]; $write = null; $except = null;
    if (stream_select($read, $write, $except, 1) !== 1 || fread($reader, 1) !== 'x') {
        throw new RuntimeException('Readiness mismatch.');
    }
    echo "23: ready\n";
} finally {
    fclose($reader); fclose($writer);
}
```

### [23-poll.php](../examples/php86/23-poll.php)

รันจาก root: `php examples/php86/23-poll.php` (ติดตั้ง Composer dependencies ก่อน)

```php
<?php
declare(strict_types=1);

use Io\Poll\Context;
use Io\Poll\Event;
use Time\Duration;

// Poll context เก็บ watcher ระหว่าง wait; local pair เพื่อทดสอบอย่างปลอดภัย
$pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
if ($pair === false) { throw new RuntimeException('Socket pair failed.'); }
[$reader, $writer] = $pair;
try {
    stream_set_blocking($reader, false);
    $context = new Context();
    $context->add(new StreamPollHandle($reader), [Event::Read], 'report');
    if ($context->wait(Duration::fromMilliseconds(0)) !== []) {
        throw new RuntimeException('Expected empty readiness.');
    }
    if (fwrite($writer, 'x') !== 1) { throw new RuntimeException('Write failed.'); }
    $ready = $context->wait(Duration::fromSeconds(1));
    if (count($ready) !== 1 || fread($reader, 1) !== 'x') {
        throw new RuntimeException('Polling mismatch.');
    }
    echo "23: poll ready\n";
} finally {
    unset($context);
    fclose($reader); fclose($writer);
}
```

### ผลลัพธ์ที่คาดหวัง

```text
23: ready; 23: poll ready
```

## Security, failures and tests

ทดสอบ empty readiness, data readiness, EOF, closed handle, max events; จำกัดจำนวน watchers และ buffer ต่อ client

## Production checklist

- [ ] ระบุ runtime/extension และ dependencies ที่ต้องใช้
- [ ] ตรวจ input, resource bounds และ error handling ที่ boundary
- [ ] ทดสอบ success/failure; ไม่ commit ข้อมูลจริงหรือ secrets
- [ ] รัน `composer check` บน 8.5/8.6 และตรวจเฉพาะ lab 8.6 บน 8.6
- [ ] ตรวจ deployment assumptions และ rollback ก่อน production

## Exercise

สร้าง bounded message decoder แยกจาก transport; ทดสอบข้อความถูกแบ่งเป็นหลาย reads และ malformed length

## References (ตรวจสอบ baseline 29 ธันวาคม 2026)

- https://www.php.net/manual/en/function.stream-select.php
- https://www.php.net/manual/en/class.io-poll-context.php
- https://www.php.net/manual/en/class.streampollhandle.php
