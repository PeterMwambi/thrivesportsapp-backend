<?php

namespace App\Enums;

enum ImagePreset
{
    case PROFILE;
    case BANNER;
    case GENERAL;

    public function maxFileSize(): int
    {
        return match ($this) {
            self::PROFILE => 500 * 1024,
            self::BANNER => 1024 * 1024,
            self::GENERAL => 500 * 1024,
        };
    }

    public function maxWidth(): int
    {
        return match ($this) {
            self::PROFILE => 800,
            self::BANNER => 2400,
            self::GENERAL => 1600,
        };
    }

    public function maxHeight(): int
    {
        return match ($this) {
            self::PROFILE => 800,
            self::BANNER => 1200,
            self::GENERAL => 1600,
        };
    }

    public function initialQuality(): int
    {
        return match ($this) {
            self::PROFILE => 85,
            self::BANNER => 88,
            self::GENERAL => 85,
        };
    }

    public function minimumQuality(): int
    {
        return match ($this) {
            self::PROFILE => 60,
            self::BANNER => 65,
            self::GENERAL => 50,
        };
    }
}
