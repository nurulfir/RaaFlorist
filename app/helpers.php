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
