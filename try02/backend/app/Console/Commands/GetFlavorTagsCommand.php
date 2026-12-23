<?php

namespace App\Console\Commands;

use App\Models\SwFlavorTag;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

#[Signature('app:get-flavor-tag-command')]
#[Description('さけのわAPIを実行してフレーバータグ未登録の内容をDBに登録するコマンド')]
class GetFlavorTagsCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $response = Http::withHeaders([
            'Content-Type' => 'application/json', ])
            ->get('https://muro.sakenowa.com/sakenowa-data/api/flavor-tags');

        $flavorTags = $response->json('tags');
        foreach ($flavorTags as $flavorTag) {
            SwFlavorTag::updateOrCreate([
                'id' => $flavorTag['id'],
            ], [
                'tag' => $flavorTag['tag'],
            ]);

        }
    }
}
