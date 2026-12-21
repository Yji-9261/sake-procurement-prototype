<?php

namespace App\Support;

use Normalizer;

final class SakeName
{
    // 幅の違いと空白だけを吸収する。丸数字など銘柄固有の表記は残す。
    public static function normalize(string $name): string
    {
        $compact = preg_replace('/[\s\p{Z}\x{FEFF}]+/u', '', $name);

        return preg_replace_callback('/[\x{FF01}-\x{FFEF}]+/u',
            static fn ($part) => Normalizer::normalize($part[0], Normalizer::FORM_KC), $compact);
    }
}
