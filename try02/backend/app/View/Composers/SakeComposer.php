<?php

namespace App\View\Composers;

use App\Models\Bottle;
use App\Models\Sake;
use Illuminate\View\View;

class SakeComposer
{
    public function compose(View $view): void
    {
        $sakes = Sake::orderBy('no')->get();

        $stocks = Bottle::inStock()
            ->join('stores', 'stores.id', '=', 'bottles.store_id')
            ->selectRaw('sake_id, stores.name as location, COUNT(*) as quantity')
            ->groupBy('sake_id', 'stores.name')->get()->groupBy('sake_id');

        // 同じ商品・仕入日・単価のボトルを保管場所にかかわらず合算する。
        $purchases = Bottle::query()->toBase()
            ->selectRaw('sake_id, purchased_on as day, purchase_price as price, COUNT(*) as qty, COUNT(*) * purchase_price as total')
            ->groupBy('sake_id', 'purchased_on', 'purchase_price')
            ->orderByDesc('purchased_on')->orderByRaw('MAX(id) DESC')
            ->get()->groupBy('sake_id');

        $products = $sakes->map(function ($sake) use ($stocks, $purchases) {
            $stock = $stocks->get($sake->id, collect())->pluck('quantity', 'location');

            return [
                'id' => $sake->id,
                'number' => $sake->no,
                'name' => $sake->name,
                'ml' => $sake->capacity,
                'region' => $sake->area_name ?? '',
                'brew' => $sake->brewery_name ?? '',
                'taste' => $sake->flavor ?? '',
                'memo' => $sake->comment ?? '',
                'glass' => $sake->glass_price,
                'go' => $sake->go_price,
                'market' => $sake->market_glass_price,
                'expected' => $sake->my_glass_price,
                'reserve' => $stock->get('ストック', 0),
                'branches' => [
                    ['stock' => $stock->get('本店', 0)],
                    ['stock' => $stock->get('2号店', 0)],
                ],
                'history' => $purchases->get($sake->id, []),
                'changes' => [],
            ];
        });

        $book = ['products' => $products, 'next' => ($sakes->max('id') ?? 0) + 1];
        $view->with('book', $book);
        $view->with('bookVersion', hash('sha256', json_encode($book, JSON_THROW_ON_ERROR)));
    }
}
