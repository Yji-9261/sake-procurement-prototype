<?php

namespace App\Http\Controllers;

use App\Models\Store;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CardAppController extends Controller
{
    // front_cards には非公開の仕様書もあるので、配信するファイルを限定する。
    private const ASSETS = [
        'sake-cards.css' => 'text/css',
        'data.js' => 'text/javascript',
        'app.js' => 'text/javascript',
        'capture.js' => 'text/javascript',
        'suggest.js' => 'text/javascript',
        'collection.js' => 'text/javascript',
        'assets/evening.svg' => 'image/svg+xml',
        'assets/sake-card-samples.jpg' => 'image/jpeg',
        'assets/ocr/tesseract.min.js' => 'text/javascript',
        'assets/ocr/worker.min.js' => 'text/javascript',
        'assets/ocr/tesseract-core-lstm.wasm.js' => 'text/javascript',
        'assets/ocr/jpn.traineddata.gz' => 'application/gzip',
        'assets/ocr/jpn_vert.traineddata.gz' => 'application/gzip',
    ];

    public function index(): Response
    {
        $html = file_get_contents(resource_path('front_cards/index.html'));
        $base = e(route('cards.index', [], false).'/');

        foreach (self::ASSETS as $asset => $type) {
            if (! in_array($type, ['text/javascript', 'text/css'], true)) {
                continue;
            }

            $version = substr(hash_file('sha256', resource_path('front_cards/'.$asset)), 0, 12);
            $html = str_replace('"'.$asset.'"', '"'.$asset.'?v='.$version.'"', $html);
        }

        $stores = Store::shopLabels();
        $names = e(implode('・', $stores));
        $html = strtr($html, [
            '__STORES__' => e(json_encode($stores, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)),
            '__STORE_NAMES__' => $names,
            '__TITLE_SUFFIX__' => $names === '' ? '' : ' ｜ '.$names,
        ]);

        return response(str_replace('<head>', '<head><base href="'.$base.'">', $html))
            ->header('Cache-Control', 'private, no-store');
    }

    public function asset(string $asset): BinaryFileResponse
    {
        abort_unless(isset(self::ASSETS[$asset]), 404);

        return response()->file(resource_path('front_cards/'.$asset), [
            'Content-Type' => self::ASSETS[$asset],
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
