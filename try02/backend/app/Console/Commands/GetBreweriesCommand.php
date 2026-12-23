<?php

namespace App\Console\Commands;

use App\Models\SwBrewery;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

#[Signature('app:get-breweries-command')]
#[Description('さけのわAPIを実行して蔵元未登録の内容をDBに登録するコマンド')]
class GetBreweriesCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $response = Http::withHeaders([
            'Content-Type' => 'application/json', ])
            ->get('https://muro.sakenowa.com/sakenowa-data/api/breweries');

        $breweries = $response->json('breweries');
        foreach ($breweries as $brewery) {
            SwBrewery::updateOrCreate([
                'id' => $brewery['id'],
            ], [
                'name' => $brewery['name'],
                'sw_area_id' => $brewery['areaId'],
            ]);
        }
    }
}
