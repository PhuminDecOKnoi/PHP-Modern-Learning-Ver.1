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
