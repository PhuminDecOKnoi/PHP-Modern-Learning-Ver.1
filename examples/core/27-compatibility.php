<?php
declare(strict_types=1);
// ระบุ charlist เดิมเมื่อ contract ต้องรักษา form feed ข้าม runtime
$value = "\f report \f";
$normalized = trim($value, " \n\r\t\v\0");
if ($normalized !== $value) { throw new RuntimeException('Trim contract changed.'); }
echo "27: explicit trim contract\n";
