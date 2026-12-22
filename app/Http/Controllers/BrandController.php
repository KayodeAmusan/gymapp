<?php

namespace App\Http\Controllers;

use App\Audit;
use App\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BrandController extends Controller
{
    public function show()
    {
        return response()->json(Brand::current());
    }

    public function image(string $id)
    {
        $valid = array_intersect_key(Brand::current(), array_flip(Brand::FILES));
        abort_unless(in_array('/brand-images/'.$id, $valid, true), 404);

        return Storage::disk('local')->response('branding/'.$id, null, ['Content-Type' => 'image/webp', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function upload($file, string $field): string
    {
        if (! function_exists('imagewebp')) {
            throw ValidationException::withMessages([$field => 'Image uploads require PHP GD with WebP support.']);
        }
        $im = @imagecreatefromstring($file->get());
        if (! $im) {
            throw ValidationException::withMessages([$field => 'Choose a valid JPEG, PNG or WebP file.']);
        }
        $limit = ['logo' => 800, 'cover' => 1920, 'favicon' => 128][$field];
        $ratio = min(1, $limit / max(imagesx($im), imagesy($im)));
        $w = max(1, (int) (imagesx($im) * $ratio));
        $h = max(1, (int) (imagesy($im) * $ratio));
        $dest = imagecreatetruecolor($w, $h);
        imagealphablending($dest, false);
        imagesavealpha($dest, true);
        imagecopyresampled($dest, $im, 0, 0, 0, 0, $w, $h, imagesx($im), imagesy($im));
        ob_start();
        $ok = imagewebp($dest, null, 90);
        $bytes = ob_get_clean();
        $id = Str::uuid().'.webp';
        abort_unless($ok && $bytes && Storage::disk('local')->put('branding/'.$id, $bytes), 500);

        return '/brand-images/'.$id;
    }

    private function luminance(string $hex): float
    {
        $rgb = array_map(function ($part) {
            $n = hexdec($part) / 255;

            return $n <= 0.04045 ? $n / 12.92 : (($n + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        return $rgb[0] * .2126 + $rgb[1] * .7152 + $rgb[2] * .0722;
    }

    public function save(Request $r)
    {
        $u = $r->user();
        abort_unless($u->role === 'super', 403);
        $rules = ['revision' => 'required|integer|min:1', 'reset' => 'sometimes|boolean', 'website' => 'nullable|url:https|max:220', 'support_email' => 'nullable|email|max:150', 'font' => 'in:system,humanist,serif,mono', 'radius' => 'in:sharp,soft,round', 'pattern' => 'in:track,solid', 'logo_only' => 'boolean'];
        foreach (['name' => 44, 'tagline' => 72, 'portal_label' => 32, 'welcome' => 50, 'intro' => 140, 'join' => 50, 'join_intro' => 140, 'footer' => 90, 'receipt_note' => 160, 'phone' => 35, 'address' => 160] as $field => $max) {
            $rules[$field] = ['sometimes', in_array($field, ['name', 'welcome', 'join', 'portal_label', 'tagline']) ? 'required' : 'nullable', 'string', 'max:'.$max, $field === 'tagline' ? 'regex:/^[^<>\x00-\x09\x0b-\x1f]+$/uD' : 'regex:/^[^<>\x00-\x1f]+$/uD'];
        }
        foreach (['accent', 'secondary', 'sidebar', 'text', 'link', 'background', 'surface'] as $color) {
            $rules[$color] = ['regex:/^#[a-fA-F0-9]{6}$/D'];
        }
        foreach (Brand::FILES as $field) {
            $rules[$field] = ['sometimes', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:3072', 'dimensions:max_width=3200,max_height=3200'];
            $rules['remove_'.$field] = 'sometimes|boolean';
        }
        if (is_string($r->tagline)) {
            $r->merge(['tagline' => str_replace("\r\n", "\n", $r->tagline)]);
        }$data = $r->validate($rules);
        $files = [];
        try {
            $result = DB::transaction(function () use ($r, $data, $u, &$files) {
                $old = Brand::current(true);
                abort_if($old['revision'] !== $r->integer('revision'), 409, 'Branding changed in another session. Reload before editing.');
                $values = $r->boolean('reset') ? Brand::DEFAULTS : array_replace($old, array_intersect_key($data, Brand::DEFAULTS));
                $values['logo_only'] = (bool) $values['logo_only'];
                foreach (['surface', 'background'] as $base) {
                    foreach (['text', 'link'] as $fg) {
                        $a = $this->luminance($values[$base]);
                        $b = $this->luminance($values[$fg]);
                        if ((max($a, $b) + .05) / (min($a, $b) + .05) < 4.5) {
                            throw ValidationException::withMessages([$fg => "Increase the contrast between $fg and $base."]);
                        }
                    }
                }
                foreach (Brand::FILES as $field) {
                    if ($r->boolean('remove_'.$field)) {
                        $values[$field] = null;
                    }
                    if (! $r->boolean('reset') && $r->hasFile($field)) {
                        $values[$field] = $files[$field] = $this->upload($r->file($field), $field);
                    }
                }
                if (! $values['logo']) {
                    $values['logo_only'] = false;
                }
                unset($values['revision']);
                DB::table('branding')->whereId(1)->update(['settings' => json_encode($values, JSON_THROW_ON_ERROR), 'revision' => $old['revision'] + 1, 'updated_at' => now()]);
                Audit::record($u, 'branding.updated', 'portal', ['revision' => $old['revision'] + 1, 'fields' => array_keys(array_diff_assoc($values, $old))]);

                return ['brand' => Brand::current(), 'old' => $old];
            });
        } catch (\Throwable $e) {
            foreach ($files as $path) {
                Storage::disk('local')->delete('branding/'.basename($path));
            }throw $e;
        }
        foreach (Brand::FILES as $field) {
            if ($result['old'][$field] && $result['brand'][$field] !== $result['old'][$field]) {
                Storage::disk('local')->delete('branding/'.basename($result['old'][$field]));
            }
        }

        return $result['brand'];
    }
}
