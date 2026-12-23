<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case InAssembly = 'in_assembly';
    case Ready = 'ready';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Pembayaran',
            self::Confirmed => 'Dikonfirmasi',
            self::InAssembly => 'Dalam Perakitan',
            self::Ready => 'Siap Kirim',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'rose',
            self::Confirmed => 'sage',
            self::InAssembly => 'sage',
            self::Ready => 'amber',
            self::Completed => 'slate',
            self::Cancelled => 'slate',
        };
    }
}
