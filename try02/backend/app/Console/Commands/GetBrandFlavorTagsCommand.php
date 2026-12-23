<?php

namespace App\Console\Commands;

use App\Models\SwBrand;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

#[Signature('app:get-brand-flavor-tag-command')]
#[Description('さけのわAPIを実行してフレーバータグ未登録の内容をDBに登録するコマンド')]
class GetBrandFlavorTagsCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $response = Http::acceptJson()
            ->get('https://muro.sakenowa.com/sakenowa-data/api/brand-flavor-tags')
            ->throw();

        foreach ($response->json('flavorTags') as $flavorTag) {
            $brand = SwBrand::find($flavorTag['brandId']);
            $brand?->flavors()->syncWithoutDetaching($flavorTag['tagIds']);
        }
    }
}
