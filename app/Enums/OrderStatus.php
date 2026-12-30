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

    /**
     * Status berikutnya yang sah. Satu-satunya sumber aturan alur pesanan.
     *
     * @return list<self>
     */
    public function nextStatuses(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::InAssembly, self::Cancelled],
            self::Confirmed => [self::InAssembly, self::Cancelled],
            self::InAssembly => [self::Ready],
            self::Ready => [self::Completed],
            self::Completed, self::Cancelled => [],
        };
    }
}
