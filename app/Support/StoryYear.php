<?php

declare(strict_types=1);

namespace App\Support;

/** The MADDRAX series runs 530 years ahead of the present. */
final class StoryYear
{
    private const int OFFSET = 530;

    public static function current(): int
    {
        return now()->year + self::OFFSET;
    }
}
