<?php

namespace App\Services;

use App\Models\Decoration;
use App\Models\Monster;

/**
 * Versi konten untuk aplikasi: berubah setiap kali monster/dekorasi diubah, sehingga aplikasi
 * hanya perlu mengunduh ulang daftar bila versinya berbeda dari cache-nya.
 */
class ContentVersion
{
    public static function current(): int
    {
        $m = Monster::withTrashed()->max('updated_at');
        $d = Decoration::max('updated_at');
        $deleted = Monster::onlyTrashed()->max('deleted_at');

        return max(array_map(fn ($v) => $v ? strtotime((string) $v) : 0, [$m, $d, $deleted]));
    }
}
