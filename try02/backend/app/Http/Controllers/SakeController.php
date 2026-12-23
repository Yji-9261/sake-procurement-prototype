<?php

namespace App\Http\Controllers;

use App\Http\Requests\SakeCreateUpdateRequest;
use App\Http\Requests\SakeIndexRequest;
use App\Models\SakeBrand;
use App\Models\SakePurchase;
use App\Models\Store;
use App\Services\SakeLabelService;
use App\Services\SakeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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

        $locations = [0 => '在庫'] + Store::shopLabels();
        $location = $request->integer('location');
        if (! isset($locations[$location])) {
            $location = 0;
        }

        $query = SakeBrand::query()
            ->nameContains($data['q'] ?? null)
            ->when($location, fn ($q) => $q->withMenuStatus($location))
            ->with('latestBottle')
            ->when($data['number'] ?? null, function ($q, $sort): void {
                $q->orderBy('number', $sort);
            })
            ->when($data['name'] ?? null, function ($q, $sort): void {
                $q->orderBy('name', $sort);
            })
            ->when($data['area'] ?? null, function ($q, $sort): void {
                $q->sortArea($sort);
            })
            ->when($data['stock'] ?? null, function ($q, $sort) use ($location): void {
                $q->orderBy($location ? 'is_listed' : 'stock', $sort);
            })
            ->when($data['purchaseDate'] ?? null, function ($q, $sort): void {
                $q->withMax('bottles', 'purchased_on')
                    ->orderBy('bottles_max_purchased_on', $sort);
            })
            ->when($data['retailPrice'] ?? null, function ($q, $sort): void {
                $q->orderBy(SakePurchase::select('retail_price')
                    ->whereColumn('sake_brand_id', 'sake_brands.id')->orderByDesc('purchased_on')->orderByDesc('id')->limit(1), $sort);
            })
            ->orderBy('number', 'asc');

        return view('sakes.index', [
            'locations' => $locations,
            'location' => $location,
            'products' => $query->paginate(100)->withQueryString(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('sakes.create', [
            'products' => SakeBrand::orderBy('number')->get(['id', 'name', 'number']),
            'today' => today('Asia/Tokyo')->toDateString(),
        ]);
    }

    public function store(SakeCreateUpdateRequest $request)
    {
        $data = $request->validated();
        DB::transaction(function () use ($data) {
            $sake = $this->sakeService->resolveSake($data['name'], $this->sakeService->productAttributes($data), $data['sakeId'] ?? null);
            $this->sakeService->addBottles($sake, $data['qty'], $data['ml'], $data['retail_price'] ?? null, $data['day']);
        }, 3);

        return to_route('sakes.index')->with('status', '入荷を保存しました。');
    }

    /**
     * Display the specified resource.
     */
    public function show(SakeBrand $sake)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(int $id)
    {
        $sake = SakeBrand::findOrFail($id);
        $shops = Store::shopLabels();
        $menus = $sake->menuItems()->join('store_menus', 'store_menus.id', '=', 'store_menu_items.store_menu_id')
            ->pluck('store_id')->flip();
        $menuStatus = [];
        foreach ($shops as $storeId => $label) {
            $menuStatus[$label] = $menus->has($storeId);
        }

        return view('sakes.edit', [
            'prices' => $sake->bottles()->orderByDesc('purchased_on')->orderByDesc('id')
                ->get(['volume_ml', 'retail_price', 'purchased_on'])->unique('volume_ml'),
            'sake' => $sake,
            'menuStatus' => $menuStatus,
        ]);
    }

    public function update(SakeCreateUpdateRequest $request, SakeBrand $sake, SakeLabelService $labels)
    {
        $files = $request->safe()->only(['front', 'back']);
        $data = $request->safe()->except(['front', 'back']);
        $labels->save($sake, $files, function (SakeBrand $sake) use ($data) {
            if (SakeBrand::withTrashed()->where('name_key', SakeBrand::nameKey($data['name']))->whereKeyNot($sake->id)->exists()) {
                throw ValidationException::withMessages(['name' => '同じ銘柄が既に登録されています。']);
            }
            $sake->update($this->sakeService->productAttributes($data));

            if (isset($data['stock'])) {
                $this->sakeService->adjustStock($sake, $data['stock'], $data['originalStock']);
            }
        });

        return to_route('sakes.index')->with('status', '商品情報を更新しました。');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(SakeBrand $sake)
    {
        $sake->delete();

        return to_route('sakes.index')->with('status', "「{$sake->name}」を削除しました。");
    }
}
