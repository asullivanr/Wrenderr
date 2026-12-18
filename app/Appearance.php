<?php

namespace App;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class Appearance
{
    public const IMAGES = ['logo' => 'Site logo', 'icon' => 'Browser icon', 'avatar' => 'Personal avatar', 'background' => 'Coming soon artwork'];
    public const FONTS = ['serif' => 'Georgia, serif', 'sans' => 'system-ui, sans-serif', 'mono' => 'Consolas, monospace'];
    public const COLORS = ['light' => '#f1f3f5', 'dark' => '#101521', 'accent' => '#514099', 'night' => '#bdaaff'];

    public static function settings(): array
    {
        $row = DB::table('installation')->find(1, ['site_name', 'homepage', 'appearance', 'password_hash']);
        abort_unless($row->password_hash, 404);
        $pages = [];
        foreach (Setup::MODES as $key => $label) {
            $pages[$key] = [
                'title' => $key === 'personal' ? $row->site_name : $label,
                'message' => match ($key) {
                    'coming-soon' => 'This site is taking shape. Check back soon.',
                    default => '',
                },
                'links' => '',
                'sections' => array_fill(0, 3, ['title' => '', 'message' => '', 'links' => '', 'enabled' => false]),
            ];
        }
        return array_replace_recursive([
            'name' => $row->site_name, 'mode' => $row->homepage, 'pages' => $pages,
            'colors' => self::COLORS, 'heading' => 'serif', 'body' => 'sans',
            'public_theme' => 'default', 'admin_theme' => 'default', 'images' => [],
            'navigation' => '', 'footer' => '', 'footer_links' => '', 'launch' => '',
            'disable_soon' => false, 'disable_maintenance' => false, 'maintenance' => false, 'notice' => 'We’ll be back shortly.',
        ], json_decode($row->appearance ?? '{}', true, flags: JSON_THROW_ON_ERROR));
    }

    public function edit()
    {
        return view('appearance', ['title' => 'Appearance', 'prefs' => self::settings(), 'modes' => Setup::MODES]);
    }

    public static function links(?string $text): array
    {
        $links = [];
        foreach (preg_split('/\R/u', trim((string) $text), -1, PREG_SPLIT_NO_EMPTY) as $line) {
            [$label, $url] = array_map('trim', array_pad(explode('|', $line, 2), 2, ''));
            if (!$label || !filter_var($url, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $url)
                || parse_url($url, PHP_URL_USER) !== null || str_contains($url, '\\')) {
                throw new \InvalidArgumentException();
            }
            $links[] = compact('label', 'url');
        }
        return $links;
    }

    public static function rules(): array
    {
        $links = ['nullable', 'string', 'max:2400', function ($field, $value, $fail) {
            try {
                self::links($value);
            } catch (\InvalidArgumentException) {
                $fail("Use one Label | https://example.org per line in $field.");
            }
        }];
        $font = ['required', Rule::in(array_keys(self::FONTS))];
        $rules = [
            'name' => 'required|string|max:120',
            'mode' => ['required', Rule::in(array_keys(Setup::MODES))],
            'heading' => $font, 'body' => $font,
            'colors' => 'required|array:light,dark,accent,night|size:4',
            'colors.*' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/D'],
            'navigation' => $links, 'footer_links' => $links,
            'footer' => 'nullable|string|max:500',
            'disable_soon' => 'boolean', 'disable_maintenance' => 'boolean', 'maintenance' => 'required|boolean', 'notice' => 'nullable|string|max:600',
            'launch' => 'nullable|date_format:Y-m-d\TH:i',
            'pages' => 'required|array:'.implode(',', array_keys(Setup::MODES)).'|size:4',
            'pages.*' => 'required|array:title,message,links,sections',
            'pages.*.title' => 'required|string|max:150',
            'pages.*.message' => 'nullable|string|max:3000',
            'pages.*.links' => $links,
            'pages.*.sections' => 'required|array:0,1,2|size:3',
            'pages.*.sections.*' => 'array:title,message,links,enabled,position',
            'pages.*.sections.*.enabled' => 'required|boolean',
            'pages.*.sections.*.position' => 'required|integer|between:1,3',
            'pages.*.sections.*.title' => 'nullable|string|max:150',
            'pages.*.sections.*.message' => 'nullable|string|max:2000',
            'pages.*.sections.*.links' => $links,
        ];
        foreach (['admin','public'] as $area) {
            $rules[$area.'_theme'] = ['required', Rule::in(Theme::choices($area))];
        }
        foreach (self::IMAGES as $role => $label) {
            $rules[$role] = 'nullable|image|mimes:jpeg,png,webp|max:1024|dimensions:max_width=4096,max_height=4096';
            $rules['remove_'.$role] = 'sometimes|boolean';
        }
        return $rules;
    }

    public function save(Request $request)
    {
        $data = $request->validate(self::rules());
        $data['images'] = self::settings()['images'];
        foreach (self::IMAGES as $role => $label) {
            unset($data[$role], $data['remove_'.$role]);
            if ($request->boolean('remove_'.$role)) {
                unset($data['images'][$role]);
            }
            if ($file = $request->file($role)) {
                $name = bin2hex(random_bytes(24)).'.'.$file->extension();
                $file->move('/branding', $name);
                $data['images'][$role] = $name;
            }
        }
        $site = ['site_name' => $data['name'], 'homepage' => $data['mode']];
        unset($data['name'], $data['mode']);
        DB::table('installation')->where('id', 1)->update($site + [
            'appearance' => json_encode($data, JSON_THROW_ON_ERROR),
        ]);
        return redirect('/admin/appearance')->with('notice', 'Appearance saved.');
    }
}


