<?php
declare(strict_types=1);

namespace App\Engineering;

use Closure;
use InvalidArgumentException;

/** เวลา monotonic แบบ nanoseconds; inject clock เพื่อทดสอบโดยไม่ sleep */
final class Deadline
{
    private readonly int $end;
    /** @var Closure(): int */
    private readonly Closure $clock;

    /** @param Closure(): int $clock */
    public function __construct(int $milliseconds, Closure $clock)
    {
        if ($milliseconds < 0 || $milliseconds > 60_000) {
            throw new InvalidArgumentException('Budget must be 0–60000 ms.');
        }
        $this->clock = $clock;
        $this->end = $clock() + $milliseconds * 1_000_000;
    }

    public function remainingNanoseconds(): int
    {
        // ไม่ติดลบเมื่อ deadline ผ่าน และไม่ใช้ wall-clock ที่อาจถูกปรับ
        return max(0, $this->end - ($this->clock)());
    }

    public function expired(): bool
    {
        return $this->remainingNanoseconds() === 0;
    }
}
