<?php

namespace Database\Seeders;

use App\Models\SwArea;
use App\Models\SakeBrand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PaginationSakeSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('ページネーション用のテストデータは開発環境専用です。');
        }

        DB::transaction(function () {
            $number = (int) SakeBrand::withTrashed()->max('number');
            $areas = array_values(array_diff(SwArea::ALL_AREA, ['不明']));
            $names = array_map(fn ($i) => sprintf('ページ確認酒%03d', $i), range(1, 120));
            $existing = SakeBrand::withTrashed()->whereIn('name_key', array_map(SakeBrand::nameKey(...), $names))
                ->pluck('name_key')->flip();
            $created = 0;
            foreach ($names as $i => $name) {
                if ($existing->has(SakeBrand::nameKey($name))) {
                    continue;
                }
                SakeBrand::create([
                    'number' => ++$number,
                    'name' => $name,
                    'area_name' => $areas[$i % count($areas)],
                    'brewery_name' => 'テスト酒造'.($i % 12 + 1),
                ]);
                $created++;
            }
            $this->command?->info("テスト銘柄を{$created}件追加しました。");
        });
    }
}
