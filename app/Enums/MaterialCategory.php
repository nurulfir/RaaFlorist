<?php

namespace App\Enums;

enum MaterialCategory: string
{
    case Flower = 'flower';
    case Wrapping = 'wrapping';
    case Ribbon = 'ribbon';
    case Accessory = 'accessory';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Flower => 'Bunga Segar',
            self::Wrapping => 'Kertas Wrapping',
            self::Ribbon => 'Pita',
            self::Accessory => 'Aksesori',
            self::Other => 'Lainnya',
        };
    }
}
