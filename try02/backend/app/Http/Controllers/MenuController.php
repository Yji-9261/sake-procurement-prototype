<?php

namespace App\Http\Controllers;

use App\Models\Sake;
use App\Models\Store;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function __invoke(): View
    {
        $stores = Store::whereIn('name', ['本店', '2号店'])->pluck('id', 'name');
        $menus = [];
        foreach (['本店', '2号店'] as $name) {
            $id = $stores->get($name);
            $menus[Store::STOCK_LABELS[$name]] = $id === null ? null : Sake::query()
                ->whereHas('bottles', fn ($query) => $query->inStockByStore($id))
                ->orderBy('no')
                ->get(['no', 'name', 'comment', 'flavor', 'glass_price', 'go_price'])
                ->map(fn (Sake $sake) => [
                    sprintf('%03d', $sake->no), $sake->name, $sake->comment, $sake->flavor,
                    $sake->glass_price, $sake->go_price,
                ])->all();
        }

        return view('sakes.menu', [
            'headings' => ['No', '銘柄名', 'コメント', 'フレーバー', 'グラス値段', '1合値段'],
            'menus' => $menus,
        ]);
    }
}
