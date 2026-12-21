<?php

namespace App\View\Composers;

use App\Models\Sake;
use Illuminate\View\View;

class SakeComposer
{
    public function compose(View $view): void
    {
        $products = Sake::with('latestBottle')
            ->withStock()
            ->orderBy('number')->get();

        $view->with('products', $products);
    }
}
