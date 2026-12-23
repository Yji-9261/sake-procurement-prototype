<?php

namespace App\Services;

use App\Models\SakeBrand;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SakeService
{
    // 呼び出し元のトランザクション内で論理削除済みを含む最大Noをロックする。
    public function resolveSake(string $name, array $attributes = [], ?int $selectedId = null): SakeBrand
    {
        $existing = SakeBrand::withTrashed()->where('name_key', SakeBrand::nameKey($name))->lockForUpdate()->first();
        if ($selectedId !== null && $selectedId !== $existing?->id) {
            throw ValidationException::withMessages(['name' => '選択した商品と銘柄が一致しません。選び直してください。']);
        }
        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            return $existing;
        }

        $next = (int) SakeBrand::withTrashed()->orderByDesc('number')->lockForUpdate()->value('number') + 1;

        return SakeBrand::create(['number' => $next, 'name' => $name] + $attributes);
    }

    public function productAttributes(array $data): array
    {
        return [
            'name' => $data['name'],
            'area_name' => $data['region'] ?? null,
            'brewery_name' => $data['brew'] ?? null,
            'flavor' => $data['taste'] ?? null,
            'comment' => $data['memo'] ?? null,
            ...Arr::only($data, ['food_pairing']),
            'market_glass_price' => $data['market_glass_price'] ?? null,
            'my_glass_price' => $data['my_glass_price'] ?? null,
        ];
    }

    public function addBottles(SakeBrand $sake, int $qty, int $volume, ?int $price, string $day, ?string $receiptId = null): void
    {
        $sake->bottles()->createMany(array_fill(0, $qty, [
            'volume_ml' => $volume,
            'retail_price' => $price,
            'purchased_on' => $day,
            'arrival_receipt_id' => $receiptId,
        ]));
        $sake->increment('stock', $qty);
    }

    // 呼び出し元で商品をロックし、商品情報と在庫を同時に確定する。
    public function adjustStock(SakeBrand $sake, int $target, int $original): void
    {
        $current = $sake->stock;
        if ($original !== $current) {
            throw ValidationException::withMessages(['stock' => '編集中に在庫が変わりました。画面を再読み込みしてください。']);
        }
        if ($target !== $current) {
            $sake->stock = $target;
            $sake->save();
        }
    }

    public function storeReceipt(array $receipt, int $userId): void
    {
        DB::transaction(function () use ($receipt, $userId) {
            $saved = DB::table('arrival_receipts')->where('id', $receipt['id'])->lockForUpdate()->first();
            if ($saved) {
                if ((int) $saved->user_id !== $userId || json_decode($saved->receipt, true)['input'] != $receipt) {
                    throw ValidationException::withMessages(['id' => 'この入荷は確定済みです。一覧をご確認ください。']);
                }

                return;
            }

            $sakes = [];
            foreach ($receipt['items'] as $item) {
                $sakes[] = $this->resolveSake($item['name'], $this->productAttributes($item), selectedId: $item['sakeId'] ?? null);
            }
            DB::table('arrival_receipts')->insert([
                'id' => $receipt['id'],
                'user_id' => $userId,
                'receipt' => json_encode(['input' => $receipt, 'sakeIds' => array_column($sakes, 'id')], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
            foreach ($receipt['items'] as $i => $item) {
                $this->addBottles($sakes[$i], $item['quantity'], $item['capacity'], $item['unitPrice'] ?? null,
                    $receipt['purchaseDate'], $receipt['id']);
            }
        }, 3);
    }
}
