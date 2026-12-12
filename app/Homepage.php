<?php

namespace App;

final class Homepage
{
    public function show()
    {
        $prefs = Appearance::settings();
        $mode = $prefs['maintenance'] ? 'maintenance' : $prefs['mode'];
        $page = $prefs['pages'][$mode] ?? [
            'title' => 'Under maintenance', 'message' => $prefs['notice'], 'links' => '', 'sections' => [],
        ];
        $sections = collect($page['sections'])->where('enabled', true)->sortBy('position');
        $response = response()->view('home', compact('prefs', 'mode', 'page', 'sections'));
        return $prefs['maintenance'] ? $response->setStatusCode(503)->header('Retry-After', '3600') : $response;
    }

    public function palette()
    {
        $prefs = Appearance::settings();
        $head = Appearance::FONTS[$prefs['heading']];
        $body = Appearance::FONTS[$prefs['body']];
        $c = $prefs['colors'];
        return response(":root{--paper:{$c['light']};--night:{$c['dark']};--day-link:{$c['accent']};--night-link:{$c['night']};--heading:$head;--body:$body}")
            ->header('Content-Type', 'text/css');
    }

    public function image(string $role)
    {
        $prefs = Appearance::settings();
        $allowed = ['logo', 'icon'];
        if (!$prefs['maintenance']) {
            $allowed[] = match ($prefs['mode']) {
                'personal' => 'avatar', 'coming-soon' => 'background', default => '',
            };
        }
        $name = $prefs['images'][$role] ?? '';
        abort_unless(in_array($role, $allowed, true) && preg_match('/^[a-f0-9]{48}\.(jpg|jpeg|png|webp)$/D', $name), 404);
        $path = "/branding/$name";
        abort_unless(is_file($path) && !is_link($path), 404);
        $mime = mime_content_type($path);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);
        return response()->file($path, ['Content-Type' => $mime]);
    }
}
