<?php
declare(strict_types=1);

// PHP 8.6 เท่านั้น: readonly default นับเป็นการ initialize แล้ว
final class ReportLimits
{
    public readonly int $maxRows = 100;
}
$limits = new ReportLimits();
// ค่า input ผ่าน type validation แล้ว จึงจำกัดช่วงด้วย clamp
$rows = clamp(150, 1, $limits->maxRows);
$names = ['B', 'A'];
$direction = SortDirection::Ascending;
// enum นี้ยังไม่ถูกยอมรับโดย sort functions โดยตรง
match ($direction) {
    SortDirection::Ascending => sort($names),
    SortDirection::Descending => rsort($names),
};
if ($rows !== 100 || $names !== ['A', 'B']) {
    throw new RuntimeException('Unexpected report limits.');
}
echo "20: 100 rows, A/B\n";
