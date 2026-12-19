<?php

namespace App\View\Composers;

use App\Models\Sake;
use Illuminate\View\View;

class SakeComposer
{
    public function compose(View $view): void
    {
        $products = Sake::with('latestBottle')
            ->withCount(['bottles as stock' => fn ($query) => $query->inStock()])
            ->orderBy('no')->get();

        $view->with('products', $products);
    }
}
