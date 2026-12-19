<?php

namespace App\Http\Controllers;

use App\Http\Requests\SakeCreateUpdateRequest;
use App\Http\Requests\SakeIndexRequest;
use App\Models\Sake;
use App\Models\Store;
use App\Services\SakeService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SakeController extends Controller
{
    private SakeService $sakeService;

    public function __construct(SakeService $sakeService)
    {
        $this->sakeService = $sakeService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(SakeIndexRequest $request)
    {
        $data = $request->validated();

        $query = Sake::query()
            ->with('latestBottle')
            ->when($data['number'] ?? null, function ($q, $sort): void {
                $q->orderBy('no', $sort);
            })
            ->when($data['name'] ?? null, function ($q, $sort): void {
                $q->orderBy('name', $sort);
            })
            ->when($data['area'] ?? null, function ($q, $sort): void {
                $q->sortArea($sort);
            })
            ->when($data['stock'] ?? null, function ($q, $sort): void {
                $q->orderBy('stock', $sort);
            })
            ->when($data['purchaseDate'] ?? null, function ($q, $sort): void {
                $q->withMax('bottles', 'purchased_on')
                    ->orderBy('bottles_max_purchased_on', $sort);
            })
            ->when($data['purchasePrice'] ?? null, function ($q, $sort): void {
                // withAggregate..親テーブルにリレーション先のカラムを追加する処理
                // ここでは最新の仕入れ値の大小でソートするために、最新の仕入れ値を取得するリレーションを追加している
                $q->withAggregate('latestBottle as latestPrice', 'purchase_price')
                    ->orderBy('latestPrice', $sort);
            })
            ->orderBy('no', 'asc');

        return view('sakes.index', [
            'products' => $query->withCount([
                'bottles as stock' => fn ($query) => $query->inStockByStore($data['location'] ?? null),
            ])->get(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $sakes = Sake::with('latestBottle')->get();

        return view('sakes.create', [
            'maxNo' => Sake::MAX_NO,
            'numberLabels' => $this->numberLabels($sakes),
            'productsByNo' => $sakes->keyBy('no')->map(fn (Sake $sake) => [
                'name' => $sake->name,
                'ml' => $sake->capacity,
                'region' => $sake->area_name,
                'brew' => $sake->brewery_name,
                'taste' => $sake->flavor,
                'memo' => $sake->comment,
                'glass_price' => $sake->glass_price,
                'go_price' => $sake->go_price,
                'market_glass_price' => $sake->market_glass_price,
                'my_glass_price' => $sake->my_glass_price,
                'price' => $sake->latestBottle?->purchase_price,
            ]),
            'today' => today('Asia/Tokyo')->toDateString(),
        ]);
    }

    public function receipt()
    {
        return view('sakes.receipt');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SakeCreateUpdateRequest $request)
    {
        $data = $request->validated();
        $attributes = $this->sakeService->productAttributes($data);

        DB::transaction(function () use ($data, $attributes) {
            // Noで自動を選択した場合nullが返ってくる
            $selectedNumber = $data['no'] ?? null;
            $sake = Sake::where('no', $selectedNumber)
                ->lockForUpdate()
                ->first();

            if ($sake) {
                $sake->update($attributes);
            } else {
                if (! $selectedNumber) {
                    $selectedNumber = $this->sakeService->getEmptyNumber();
                }
                $sake = Sake::create(['no' => $selectedNumber] + $attributes);
            }

            $this->sakeService->addBottles($sake, $data['qty'], $data['price'], $data['day'],
                Store::where('name', 'ストック')->firstOrFail()->id);
        });

        return to_route('sakes.index')->with('status', '入荷を保存しました。');
    }

    /**
     * Display the specified resource.
     */
    public function show(Sake $sake)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(int $id)
    {
        $sake = Sake::findOrFail($id);
        $counts = $sake->bottles()->inStock()->selectRaw('store_id, count(*) as qty')
            ->groupBy('store_id')->pluck('qty', 'store_id');
        $ids = Store::whereIn('name', array_keys(Store::STOCK_LABELS))->pluck('id', 'name');

        return view('sakes.edit', [
            'maxNo' => Sake::MAX_NO,
            'sake' => $sake,
            'stock' => collect(Store::STOCK_LABELS)->map(fn ($label, $name) => $counts->get($ids->get($name), 0)),
            'numberLabels' => $this->numberLabels(Sake::get(['no', 'name', 'capacity'])),
        ]);
    }

    private function numberLabels(Collection $sakes): array
    {
        return $sakes->mapWithKeys(fn (Sake $sake) => [
            $sake->no => sprintf('%03d　%s（%dml）', $sake->no, $sake->name, $sake->capacity),
        ])->all();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(SakeCreateUpdateRequest $request, Sake $sake)
    {
        DB::transaction(function () use ($request, $sake) {
            $data = $request->validated();

            $sake = Sake::lockForUpdate()->findOrFail($sake->id);

            // すでに設定済みの酒 No なら交換
            $number = $data['no'];
            $swapSake = Sake::where('no', $number)
                ->whereKeyNot($sake->id)
                ->lockForUpdate()
                ->first();

            // 一旦、No交換用のsakeを割り振られない0を設定する
            $swapSake?->update(['no' => 0]);

            $originalNo = $sake->no;
            $sake->update(['no' => $number] + $this->sakeService->productAttributes($data));
            $swapSake?->update(['no' => $originalNo]);

            if (isset($data['stock'])) {
                $this->sakeService->adjustStock($sake, $data['stock'], $data['originalStock']);
            }
        });

        return to_route('sakes.index')->with('status', '商品情報を更新しました。');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Sake $sake)
    {
        //
    }
}
