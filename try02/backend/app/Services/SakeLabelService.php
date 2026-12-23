<?php

namespace App\Services;

use App\Models\SakeBrand;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class SakeLabelService
{
    public const IMAGE_RULES = ['file', 'mimetypes:image/jpeg', 'dimensions:max_width=4096,max_height=4096', 'max:4096'];

    public function save(SakeBrand $sake, array $files, ?Closure $update = null): void
    {
        $disk = Storage::disk('local');
        $dir = 'labels/'.$sake->id.'/'.Str::uuid();
        try {
            foreach ($files as $side => $file) {
                if (! $disk->putFileAs($dir, $file, "$side.jpg")) {
                    throw new \RuntimeException('ラベルの保存に失敗しました。');
                }
            }
            $old = DB::transaction(function () use ($sake, $dir, $files, $update) {
                $brand = SakeBrand::whereKey($sake->id)->where('name_key', $sake->name_key)->lockForUpdate()->firstOrFail();
                if ($update) {
                    $update($brand);
                }
                if (! $files) {
                    return [];
                }
                $old = [];
                if (isset($files['front'])) {
                    $old[] = $brand->front_label_path;
                    $brand->front_label_path = "$dir/front.jpg";
                }
                if (isset($files['back'])) {
                    $old[] = $brand->back_label_path;
                    $brand->back_label_path = "$dir/back.jpg";
                }
                $brand->saveOrFail();

                return array_filter($old);
            });
        } catch (Throwable $e) {
            $disk->deleteDirectory($dir);
            throw $e;
        }
        if ($old) {
            $disk->delete(array_values($old));
        }
    }
}
