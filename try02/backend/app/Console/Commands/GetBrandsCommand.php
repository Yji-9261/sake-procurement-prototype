<?php

namespace App\Console\Commands;

use App\Models\SwBrand;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

#[Signature('app:get-brands-command')]
#[Description('さけのわAPIを実行して銘柄未登録の内容をDBに登録するコマンド')]
class GetBrandsCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $response = Http::withHeaders([
            'Content-Type' => 'application/json', ])
            ->get('https://muro.sakenowa.com/sakenowa-data/api/brands');

        $brands = $response->json('brands');
        foreach ($brands as $brand) {
            SwBrand::updateOrCreate([
                'id' => $brand['id'],
            ], [
                'name' => $brand['name'],
                'sw_brewery_id' => $brand['breweryId'],
            ]);
        }
    }
}
