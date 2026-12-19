<?php

namespace App\Services;

use App\Models\Sake;
use App\Models\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SakeService
{
    public function __construct() {}

    /**
     * sakesテーブルのnoカラムの空き番号を取得する
     *
     * @throws ValidationException
     */
    public function getEmptyNumber(): ?int
    {
        $numbers = Sake::pluck('no');
        $autoNumber = collect(range(1, Sake::MAX_NO))->diff($numbers)->first();
        if (! $autoNumber) {
            throw ValidationException::withMessages(['no' => '空きの商品Noがありません。管理者に連絡し、登録数を増やすようにしてください。']);
        }

        return $autoNumber;
    }

    public function productAttributes(array $data): array
    {
        return [
            'name' => $data['name'],
            'capacity' => $data['ml'],
            'area_name' => $data['region'] ?? null,
            'brewery_name' => $data['brew'] ?? null,
            'flavor' => $data['taste'] ?? null,
            'comment' => $data['memo'] ?? null,
            'glass_price' => $data['glass_price'] ?? null,
            'go_price' => $data['go_price'] ?? null,
            'market_glass_price' => $data['market_glass_price'] ?? null,
            'my_glass_price' => $data['my_glass_price'] ?? null,
        ];
    }

    public function addBottles(Sake $sake, int $qty, int $price, string $day, int $storeId): void
    {
        $sake->bottles()->createMany(array_fill(0, $qty, [
            'store_id' => $storeId,
            'purchase_price' => $price,
            'purchased_on' => $day,
        ]));
    }

    // 呼び出し元で商品をロックし、商品情報と在庫を同時に確定する。
    public function adjustStock(Sake $sake, array $target, array $original): void
    {
        $stores = Store::whereIn('name', array_keys(Store::STOCK_LABELS))->pluck('id', 'name');
        $active = $sake->bottles()->inStock()->orderBy('purchased_on')->orderBy('id')
            ->lockForUpdate()->get()->groupBy('store_id');
        $surplus = [];
        $shortages = [];

        foreach (Store::STOCK_LABELS as $name => $label) {
            $storeId = $stores->get($name);
            if (! $storeId) {
                throw ValidationException::withMessages(['stock' => $label.'が未登録です。']);
            }
            $bottles = $active->get($storeId, collect());
            if ((int) $original[$name] !== $bottles->count()) {
                throw ValidationException::withMessages(['stock' => '編集中に在庫が変わりました。画面を再読み込みしてください。']);
            }
            $change = (int) $target[$name] - $bottles->count();
            if ($change < 0) {
                array_push($surplus, ...$bottles->take(-$change)->all());
            } elseif ($change > 0) {
                $shortages[$storeId] = $change;
            }
        }

        // 仕入れ情報を保持したまま店舗間で移動し、総数の差分だけを増減する。
        $latest = $sake->latestBottle;
        $next = 0;
        foreach ($shortages as $storeId => $count) {
            while ($count > 0 && isset($surplus[$next])) {
                $surplus[$next++]->update(['store_id' => $storeId]);
                $count--;
            }
            if ($count > 0) {
                if (! $latest || $count > 999) {
                    throw ValidationException::withMessages(['stock' => '仕入れ履歴がない場合や一度に1000本以上追加する場合は入荷処理をご利用ください。']);
                }
                $this->addBottles($sake, $count, $latest->purchase_price, $latest->purchased_on->toDateString(), $storeId);
            }
        }
        $finished = array_slice($surplus, $next);
        if ($finished) {
            $sake->bottles()->whereKey(array_column($finished, 'id'))->update(['finished_at' => now()]);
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
            $newProducts = [];
            foreach ($receipt['items'] as $i => $item) {
                if (isset($item['sakeId'])) {
                    $sake = Sake::whereKey($item['sakeId'])->where('name', $item['name'])
                        ->where('capacity', $item['capacity'])->lockForUpdate()->first();
                    if (! $sake) {
                        throw ValidationException::withMessages(["items.$i.name" => ($i + 1).'行目の商品を選び直してください。']);
                    }
                } else {
                    // 新規を選んだ場合は同名の既存商品に自動で入荷しない。
                    $key = json_encode([$item['name'], (int) $item['capacity']], JSON_THROW_ON_ERROR);
                    $sake = $newProducts[$key] ??= Sake::create([
                        'no' => $this->getEmptyNumber(),
                        'name' => $item['name'],
                        'capacity' => $item['capacity'],
                    ]);
                }
                $this->addBottles($sake, $item['quantity'], $item['unitPrice'], $receipt['purchaseDate'], $stock->id);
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
