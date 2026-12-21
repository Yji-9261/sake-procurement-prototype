<?php

namespace App\Services;

use App\Models\Sake;
use App\Models\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SakeService
{
    // 手動・レシートとも呼び出し元で共通ストック行をロックして採番を直列化する。
    public function resolveSake(string $name, array $attributes = [], ?int $selectedId = null): Sake
    {
        $existing = Sake::withTrashed()->where('name_key', Sake::nameKey($name))->lockForUpdate()->first();
        if ($selectedId !== null && $selectedId !== $existing?->id) {
            throw ValidationException::withMessages(['name' => '選択した商品と銘柄が一致しません。選び直してください。']);
        }
        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            return $existing;
        }

        $next = (int) Sake::withTrashed()->orderByDesc('number')->lockForUpdate()->value('number') + 1;

        $sake = Sake::create([
            'number' => $next,
            'name' => $name,
            'area_name' => $attributes['area_name'] ?? null,
            'brewery_name' => $attributes['brewery_name'] ?? null,
        ]);
        $sake->menu()->create($attributes['menu'] ?? []);

        return $sake;
    }

    public function productAttributes(array $data): array
    {
        return [
            'name' => $data['name'],
            'area_name' => $data['region'] ?? null,
            'brewery_name' => $data['brew'] ?? null,
            'menu' => [
                'flavor' => $data['taste'] ?? null,
                'comment' => $data['memo'] ?? null,
                'glass_price' => $data['glass_price'] ?? null,
                'go_price' => $data['go_price'] ?? null,
                'market_glass_price' => $data['market_glass_price'] ?? null,
                'my_glass_price' => $data['my_glass_price'] ?? null,
            ],
        ];
    }

    public function addBottles(Sake $sake, int $qty, int $volume, ?int $price, string $day, int $storeId): void
    {
        $sake->bottles()->createMany(array_fill(0, $qty, [
            'volume_ml' => $volume,
            'retail_price' => $price,
            'purchased_on' => $day,
        ]));
        $sake->stocks()->firstOrCreate(['store_id' => $storeId])->increment('quantity', $qty);
    }

    // 呼び出し元で商品をロックし、商品情報と在庫を同時に確定する。
    public function adjustStock(Sake $sake, array $target, array $original): void
    {
        $stores = Store::whereIn('name', array_keys(Store::STOCK_LABELS))->pluck('id', 'name');
        $active = $sake->stocks()->lockForUpdate()->pluck('quantity', 'store_id');

        foreach (Store::STOCK_LABELS as $name => $label) {
            $storeId = $stores->get($name);
            if (! $storeId) {
                throw ValidationException::withMessages(['stock' => $label.'が未登録です。']);
            }
            $current = (int) $active->get($storeId, 0);
            if ((int) $original[$name] !== $current) {
                throw ValidationException::withMessages(['stock' => '編集中に在庫が変わりました。画面を再読み込みしてください。']);
            }
            if ((int) $target[$name] !== $current) {
                $sake->stocks()->updateOrCreate(['store_id' => $storeId], ['quantity' => $target[$name]]);
            }
        }
    }

    public function storeReceipt(array $receipt, int $userId): void
    {
        DB::transaction(function () use ($receipt, $userId) {
            // 同じ受付IDの再送と、同時に届く入荷確定を直列化する。
            $stock = Store::where('name', 'ストック')->lockForUpdate()->first();
            if (! $stock) {
                throw ValidationException::withMessages(['store' => '保管場所「ストック」が未登録です。']);
            }
            $saved = DB::table('arrival_receipts')->where('id', $receipt['id'])->first();
            if ($saved) {
                if ((int) $saved->user_id !== $userId || json_decode($saved->receipt, true)['input'] != $receipt) {
                    throw ValidationException::withMessages(['id' => 'この入荷は確定済みです。一覧をご確認ください。']);
                }

                return;
            }

            $sakeIds = [];
            foreach ($receipt['items'] as $item) {
                $sake = $this->resolveSake($item['name'], selectedId: $item['sakeId'] ?? null);
                $this->addBottles($sake, $item['quantity'], $item['capacity'], $item['unitPrice'] ?? null,
                    $receipt['purchaseDate'], $stock->id);
                $sakeIds[] = $sake->id;
            }

            DB::table('arrival_receipts')->insert([
                'id' => $receipt['id'],
                'user_id' => $userId,
                'receipt' => json_encode(['input' => $receipt, 'sakeIds' => $sakeIds], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
        }, 3);
    }
}
