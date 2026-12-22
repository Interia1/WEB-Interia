<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;

class ProductFiles
{
    public function update(Request $request, Product $product): void
    {
        $input = $request->validate([
            'attachments' => ['sometimes', 'array:'.implode(',', array_keys(Product::FILE_GROUPS))],
            'attachments.*' => ['array:visible,links,uploads,remove'],
            'attachments.*.visible' => ['required', 'boolean'],
            'attachments.*.links' => ['nullable', 'string', 'max:20000'],
            'attachments.*.uploads' => ['array', 'max:20'],
            'attachments.*.uploads.*' => ['required', 'file', 'max:20480', 'extensions:pdf,png,jpg,jpeg,webp,step,stp,stl,obj,ifc,dwg,dxf,glb,gltf,zip'],
            'attachments.gallery.uploads.*' => Rule::forEach(fn ($file) => [
                'required', 'file', 'max:20480', 'extensions:pdf,png,jpg,jpeg,webp',
                ...($file instanceof UploadedFile && strtolower($file->getClientOriginalExtension()) === 'pdf'
                    ? ['mimes:pdf'] : ['image', 'mimes:png,jpg,jpeg,webp']),
            ]),
            'attachments.*.remove' => ['array'],
            'attachments.*.remove.*' => ['uuid'],
        ])['attachments'] ?? [];

        $groups = $product->file_groups ?? [];
        foreach ($input as $key => $group) {
            $files = $groups[$key]['files'] ?? [];
            foreach ($group['remove'] ?? [] as $id) {
                if (isset($files[$id]['path'])) {
                    $path = $files[$id]['path'];
                    DB::afterCommit(fn () => self::deleteUpload($path));
                }
                unset($files[$id]);
            }

            $urls = preg_split('/\R/u', $group['links'] ?? '', -1, PREG_SPLIT_NO_EMPTY);
            foreach ($urls as $url) {
                $url = trim($url);
                Validator::make(['url' => $url], ['url' => ['required', 'url:http,https', 'max:2048']], [
                    'url.*' => Product::FILE_GROUPS[$key].': zadajte platnú adresu HTTP alebo HTTPS na každý riadok.',
                ])->validate();
                $name = mb_scrub(rawurldecode(basename(parse_url($url, PHP_URL_PATH) ?? '')));
                $files[(string) Str::uuid()] = ['name' => $name ?: parse_url($url, PHP_URL_HOST), 'url' => $url];
            }
            foreach ($group['uploads'] ?? [] as $upload) {
                $id = (string) Str::uuid();
                $path = $upload->storeAs('product-files/'.$product->id, $id, 'local');
                if ($path === false) {
                    throw new RuntimeException('Súbor produktu sa nepodarilo uložiť.');
                }
                DB::afterRollBack(fn () => self::deleteUpload($path));
                $files[$id] = ['name' => $upload->getClientOriginalName(), 'path' => $path];
            }
            $groups[$key] = ['visible' => (bool) $group['visible'], 'files' => $files];
        }
        if ($input) {
            $product->file_groups = $groups;
            $product->save();
        }
    }

    public static function deleteUpload(string $path): void
    {
        if (! Storage::disk('local')->delete($path)) {
            throw new RuntimeException('Súbor produktu sa nepodarilo odstrániť.');
        }
    }
}
