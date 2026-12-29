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
/**
 * @param list<string> $names
 * @return list<string>
 */
function orderedNames(array $names, SortDirection $direction): array
{
    // enum นี้ยังไม่ถูกยอมรับโดย sort functions โดยตรง
    match ($direction) {
        SortDirection::Ascending => sort($names),
        SortDirection::Descending => rsort($names),
    };
    return $names;
}
$names = orderedNames(['B', 'A'], SortDirection::Ascending);
if (orderedNames(['B', 'A'], SortDirection::Descending) !== ['B', 'A']) {
    throw new RuntimeException('Descending sort failed.');
}
if ($rows !== 100 || $names !== ['A', 'B']) {
    throw new RuntimeException('Unexpected report limits.');
}
echo "20: 100 rows, A/B\n";
