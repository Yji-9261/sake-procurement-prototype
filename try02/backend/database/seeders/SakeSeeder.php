<?php

namespace Database\Seeders;

use App\Models\SakeBrand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SakeSeeder extends Seeder
{
    // 表示確認用。商品番号、商品名、県、蔵元、容量、味、グラス価格、税込定価、経過日数、仕入本数、共通在庫
    private const SAMPLES = [
        [1, '獺祭 磨き三割九分', '山口県', '獺祭', 1800, '華やか、甘口', 850, 5500, 0, 4, 2],
        [2, '田酒', '青森県', '西田酒造店', 1800, '米の旨み、まろやか', 650, 3200, 2, 3, 0],
        [3, '風の森 秋津穂 657', '奈良県', '油長酒造', 720, '微発泡、爽やか', 750, 1650, 4, 3, 3],
        [4, '黒龍 いっちょらい', '福井県', '黒龍酒造', 1800, '吟醸香、軽快', 700, 3850, 6, 1, 0],
        [5, '仙禽 モダン', '栃木県', 'せんきん', 1800, '柑橘、甘酸っぱい', 700, 3600, 8, 3, 1],
        [6, '久保田 千寿', '新潟県', '朝日酒造', 1800, '淡麗、辛口', 600, 2750, 10, 5, 3],
        [7, '作 恵乃智', '三重県', '清水清三郎商店', 1800, '洋梨、なめらか', 700, 3740, 12, 1, 0],
        [8, '八海山', '新潟県', '八海醸造', 1800, 'すっきり、辛口', 550, 2590, 14, 0, 0],
        [9, '獺祭 磨き三割九分', '山口県', '獺祭', 720, '華やか、甘口', 900, 2700, 3, 2, 1],
        [10, '醸し人九平次 純米大吟醸 山田錦', '愛知県', '萬乗醸造', 720, '果実味、酸味', 950, 2450, 1, 2, 1],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $today = today('Asia/Tokyo');

            $created = [];
            foreach (self::SAMPLES as [$no, $name, $area, $brewery, $capacity, $flavor, $glass, $price, $days, $purchased, $stock]) {
                $key = SakeBrand::nameKey($name);
                if (! isset($created[$key]) && SakeBrand::withTrashed()->where('number', $no)->orWhere('name_key', $key)->exists()) {
                    continue;
                }
                $sake = $created[$key] ??= SakeBrand::create([
                    'number' => $no,
                    'name' => $name,
                    'area_name' => $area,
                    'brewery_name' => $brewery,
                    'flavor' => $flavor,
                    'glass_price' => $glass,
                    'go_price' => $glass * 2 - 100,
                    'market_glass_price' => $glass + 100,
                    'my_glass_price' => $glass + 50,
                    'comment' => '一覧表示用のサンプル',
                ]);

                $day = $today->copy()->subDays($days);
                $inStock = $purchased > 0;
                $previous = $inStock ? $day->copy()->subDays(14) : $day;
                // 前回入荷分は消費済み。在庫切れの商品も仕入れ履歴を残す。
                $sake->bottles()->create([
                    'volume_ml' => $capacity,
                    'retail_price' => $inStock ? $price - 100 : $price,
                    'purchased_on' => $previous,
                ]);

                if ($purchased) {
                    $sake->bottles()->createMany(array_fill(0, $purchased, [
                        'volume_ml' => $capacity,
                        'retail_price' => $price,
                        'purchased_on' => $day,
                    ]));
                }
                if ($stock) {
                    $sake->increment('stock', $stock);
                }
            }
        });
    }
}
