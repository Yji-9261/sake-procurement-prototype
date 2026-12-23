<?php

namespace App\Support;

use App\Models\SakeBrand;

final class LabelCandidates
{
    public static function find(string $name): array
    {
        $query = mb_strtolower(SakeName::normalize($name));
        if ($query === '') {
            return [];
        }
        $pairs = self::pairs($query);
        $matches = [];
        foreach (SakeBrand::select('id', 'number', 'name', 'area_name', 'brewery_name')->cursor() as $brand) {
            $target = mb_strtolower(SakeName::normalize($brand->name));
            if ($target === '') {
                continue;
            }
            if ($query === $target) {
                $score = 3;
            } elseif (str_contains($query, $target) || str_contains($target, $query)) {
                $score = 1 + min(mb_strlen($query), mb_strlen($target)) / max(mb_strlen($query), mb_strlen($target));
            } else {
                // 連続する2文字の一致率を比較し、銘柄名の先頭が同じものを優先する。
                $other = self::pairs($target);
                $common = count(array_intersect_key($pairs, $other));
                if (! $common) {
                    continue;
                }
                $score = 2 * $common / (count($pairs) + count($other));
                if (mb_substr($query, 0, 2) === mb_substr($target, 0, 2)) {
                    $score += 0.4;
                }
                if ($score < 0.4) {
                    continue;
                }
            }
            $matches[] = ['score' => $score, 'brand' => $brand];
        }
        usort($matches, fn ($a, $b) => ($b['score'] <=> $a['score']) ?: ($a['brand']->number <=> $b['brand']->number));

        return array_map(function ($match) {
            $brand = $match['brand'];

            return [
                'number' => $brand->number,
                'name' => $brand->name,
                'area' => $brand->area_name,
                'brewery' => $brand->brewery_name,
                'url' => route('sakes.labels.update', $brand, false),
            ];
        }, array_slice($matches, 0, 5));
    }

    private static function pairs(string $value): array
    {
        $chars = mb_str_split($value);
        $pairs = [];
        for ($i = 1; $i < count($chars); $i++) {
            $pairs[$chars[$i - 1].$chars[$i]] = true;
        }

        return $pairs;
    }
}
