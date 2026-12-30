<?php

if (! function_exists('rupiah')) {
    /**
     * Format angka ke rupiah standar Indonesia: Rp 1.450.000
     */
    function rupiah($amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('jumlah')) {
    /**
     * Format kuantitas tanpa desimal yang tidak perlu: 12 -> "12", 12.5 -> "12,5"
     */
    function jumlah($value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
    }
}
