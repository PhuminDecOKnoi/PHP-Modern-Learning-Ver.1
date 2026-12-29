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
