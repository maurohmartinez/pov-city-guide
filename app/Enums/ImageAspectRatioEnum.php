<?php

namespace App\Enums;

use App\Traits\Enum;

/**
 * Crop ratio of an article body images block. The value is stored on the block (`aspect_ratio`)
 * and matches the frontend `ratio-*` CSS class names; the label is what admins see.
 */
enum ImageAspectRatioEnum: string
{
    use Enum;

    case RATIO_16X9 = '16x9';
    case RATIO_1X1 = '1x1';

    public static function default(): self
    {
        return self::RATIO_16X9;
    }

    public function label(): string
    {
        return match ($this) {
            self::RATIO_16X9 => '16:9',
            self::RATIO_1X1 => '1:1',
        };
    }

    /**
     * Width divided by height.
     */
    public function ratio(): float
    {
        return match ($this) {
            self::RATIO_16X9 => 16 / 9,
            self::RATIO_1X1 => 1,
        };
    }
}
