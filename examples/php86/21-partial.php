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
