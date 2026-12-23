<?php

namespace App\Console\Commands;

use App\Models\SwArea;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

#[Signature('app:get-area-command')]
#[Description('さけのわAPIを実行してエリア未登録の内容をDBに登録するコマンド')]
class GetAreasCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $response = Http::withHeaders([
            'Content-Type' => 'application/json', ])
            ->get('https://muro.sakenowa.com/sakenowa-data/api/areas');

        // さけのわでエリア未定義の蔵元は sw_area_id が 0。
        SwArea::updateOrCreate(['id' => 0], ['name' => 'その他']);

        $areas = $response->json('areas');
        foreach ($areas as $area) {
            SwArea::updateOrCreate([
                'id' => $area['id'],
            ], [
                'name' => $area['name'],
            ]);
        }
    }
}
