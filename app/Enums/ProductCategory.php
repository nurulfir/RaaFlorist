<?php

namespace App\Enums;

enum ProductCategory: string
{
    case Satin = 'satin';
    case Kriwil = 'kriwil';
    case Artificial = 'artificial';
    case Money = 'money';
    case Mixed = 'mixed';
    case Lily = 'lily';
    case Pipe = 'pipe';
    case Snack = 'snack';
    case Cigarette = 'cigarette';
    case Gift = 'gift';
    case Addon = 'addon';

    public function label(): string
    {
        return match ($this) {
            self::Satin => 'Satin',
            self::Kriwil => 'Satin Kriwil',
            self::Artificial => 'Artificial',
            self::Money => 'Money Bouquet',
            self::Mixed => 'Thumbelina & Korean',
            self::Lily => 'Lily',
            self::Pipe => 'Pipe Cleaner',
            self::Snack => 'Snack & Kopi',
            self::Cigarette => 'Rokok',
            self::Gift => 'Boneka & Kado',
            self::Addon => 'Tambahan Aksesori',
        };
    }
}
