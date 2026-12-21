<?php

namespace App\Http\Controllers;

use App\Models\Sake;
use App\Models\Store;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class SakeQrController extends Controller
{
    public function index(Request $request): View
    {
        $stores = Store::where('type', 0)->orderBy('id')->get();
        $store = $request->has('store')
            ? $stores->find($request->integer('store'))
            : $stores->first();
        abort_if($request->has('store') && ! $store, 404);

        $sakes = $store?->sakes()->wherePivot('quantity', '>', 0)
            ->orderBy('number')->get() ?? collect();

        return view('sakes.qr.index', compact('stores', 'store', 'sakes'));
    }

    public function show(Store $store, string $number): View
    {
        abort_unless((int) $store->type === 0, 404);
        $sake = $store->sakes()->wherePivot('quantity', '>', 0)
            ->where('number', $number)->firstOrFail();

        // トンネル経由でも署名が一致するよう、パスに署名してから公開URLにする。
        $path = URL::signedRoute('qr.scan', [$store->id, $sake->number], absolute: false);
        $url = url($path);
        $writer = new Writer(new ImageRenderer(new RendererStyle(512, 4), new SvgImageBackEnd));
        $qr = base64_encode($writer->writeString($url, ecLevel: ErrorCorrectionLevel::M()));

        return view('sakes.qr.show', compact('store', 'sake', 'url', 'qr'));
    }

    public function scan(Store $store, string $number): View
    {
        abort_unless((int) $store->type === 0, 404);

        return view('sakes.qr.scan', [
            'sake' => Sake::where('number', $number)->firstOrFail(),
            'date' => now('Asia/Tokyo'),
        ]);
    }
}
