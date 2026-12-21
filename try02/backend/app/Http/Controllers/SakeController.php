<?php

namespace App\Http\Controllers;

use App\Http\Requests\SakeCreateUpdateRequest;
use App\Http\Requests\SakeIndexRequest;
use App\Models\Bottle;
use App\Models\Sake;
use App\Models\Store;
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

        $query = Sake::query()
            ->withStock($data['location'] ?? null)->with('latestBottle')
            ->when($data['number'] ?? null, function ($q, $sort): void {
                $q->orderBy('number', $sort);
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
            ->when($data['retailPrice'] ?? null, function ($q, $sort): void {
                $q->orderBy(Bottle::select('retail_price')
                    ->whereColumn('sake_brand_id', 'sake_brands.id')->orderByDesc('purchased_on')->orderByDesc('id')->limit(1), $sort);
            })
            ->orderBy('number', 'asc');

        return view('sakes.index', [
            'products' => $query->get(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('sakes.create', [
            'products' => Sake::orderBy('number')->get(['id', 'name', 'number']),
            'today' => today('Asia/Tokyo')->toDateString(),
        ]);
    }

    public function store(SakeCreateUpdateRequest $request)
    {
        $data = $request->validated();
        DB::transaction(function () use ($data) {
            $stock = Store::where('name', 'ストック')->lockForUpdate()->firstOrFail();
            $sake = $this->sakeService->resolveSake($data['name'], $this->sakeService->productAttributes($data), $data['sakeId'] ?? null);
            $this->sakeService->addBottles($sake, $data['qty'], $data['ml'], $data['retail_price'] ?? null, $data['day'], $stock->id);
        }, 3);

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
        $counts = $sake->stocks()->pluck('quantity', 'store_id');
        $ids = Store::whereIn('name', array_keys(Store::STOCK_LABELS))->pluck('id', 'name');

        return view('sakes.edit', [
            'prices' => $sake->bottles()->orderByDesc('purchased_on')->orderByDesc('id')
                ->get(['volume_ml', 'retail_price', 'purchased_on'])->unique('volume_ml'),
            'sake' => $sake,
            'stock' => collect(Store::STOCK_LABELS)->map(fn ($label, $name) => $counts->get($ids->get($name), 0)),
        ]);
    }

    public function update(SakeCreateUpdateRequest $request, Sake $sake)
    {
        DB::transaction(function () use ($request, $sake) {
            $data = $request->validated();

            $sake = Sake::lockForUpdate()->findOrFail($sake->id);

            if (Sake::withTrashed()->where('name_key', Sake::nameKey($data['name']))->whereKeyNot($sake->id)->exists()) {
                throw ValidationException::withMessages(['name' => '同じ銘柄が既に登録されています。']);
            }
            $attributes = $this->sakeService->productAttributes($data);
            $menu = $attributes['menu'];
            unset($attributes['menu']);
            $sake->update($attributes);
            $sake->menu()->updateOrCreate([], $menu);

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
