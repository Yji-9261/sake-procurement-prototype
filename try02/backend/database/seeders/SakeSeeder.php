<?php

namespace Database\Seeders;

use App\Models\Sake;
use App\Models\Store;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SakeSeeder extends Seeder
{
    // 表示確認用。商品番号、商品名、県、蔵元、容量、味、グラス価格、仕入単価、経過日数、在庫（ストック・本店・2号店）
    private const SAMPLES = [
        [1, '獺祭 磨き三割九分', '山口県', '獺祭', 1800, '華やか、甘口', 850, 5500, 0, [2, 1, 1]],
        [2, '田酒', '青森県', '西田酒造店', 1800, '米の旨み、まろやか', 650, 3200, 2, [0, 2, 1]],
        [3, '風の森 秋津穂 657', '奈良県', '油長酒造', 720, '微発泡、爽やか', 750, 1650, 4, [3, 0, 0]],
        [4, '黒龍 いっちょらい', '福井県', '黒龍酒造', 1800, '吟醸香、軽快', 700, 3850, 6, [0, 1, 0]],
        [5, '仙禽 モダン', '栃木県', 'せんきん', 1800, '柑橘、甘酸っぱい', 700, 3600, 8, [1, 0, 2]],
        [6, '久保田 千寿', '新潟県', '朝日酒造', 1800, '淡麗、辛口', 600, 2750, 10, [3, 1, 1]],
        [7, '作 恵乃智', '三重県', '清水清三郎商店', 1800, '洋梨、なめらか', 700, 3740, 12, [0, 0, 1]],
        [8, '八海山', '新潟県', '八海醸造', 1800, 'すっきり、辛口', 550, 2590, 14, [0, 0, 0]],
        [9, '獺祭 磨き三割九分', '山口県', '獺祭', 720, '華やか、甘口', 900, 2700, 3, [1, 1, 0]],
        [10, '醸し人九平次 純米大吟醸 山田錦', '愛知県', '萬乗醸造', 720, '果実味、酸味', 950, 2450, 1, [1, 0, 1]],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $today = today('Asia/Tokyo');
            $stores = collect(['ストック', '本店', '2号店'])
                ->map(fn ($name) => Store::firstOrCreate(['name' => $name]));

            foreach (self::SAMPLES as [$no, $name, $area, $brewery, $capacity, $flavor, $glass, $price, $days, $counts]) {
                if (Sake::where('no', $no)->orWhere(fn ($q) => $q->where('name', $name)->where('capacity', $capacity))->exists()) {
                    continue;
                }

                $sake = Sake::create([
                    'no' => $no,
                    'name' => $name,
                    'capacity' => $capacity,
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
                $inStock = array_sum($counts) > 0;
                $previous = $inStock ? $day->copy()->subDays(14) : $day;
                // 前回入荷分は消費済み。在庫切れの商品も仕入れ履歴を残す。
                $sake->bottles()->create([
                    'store_id' => $stores[1]->id,
                    'purchase_price' => $inStock ? $price - 100 : $price,
                    'purchased_on' => $previous,
                    'opened_at' => $previous->copy()->addDay(),
                    'finished_at' => $previous->copy()->addDays(3),
                ]);

                foreach ($counts as $index => $count) {
                    // ストア紐つけ
                    $sake->stores()->attach($stores[$index]->id);

                    for ($i = 0; $i < $count; $i++) {
                        $sake->bottles()->create([
                            'store_id' => $stores[$index]->id,
                            'purchase_price' => $price,
                            'purchased_on' => $day,
                            'opened_at' => $index > 0 && $i === 0 && $days > 0 ? $today : null,
                        ]);
                    }
                }
            }
        });
    }
}
