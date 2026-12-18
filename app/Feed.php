<?php

namespace App;

use Illuminate\Support\Facades\DB;
use XMLWriter;

final class Feed
{
    private static function posts()
    {
        return DB::table('entries')->where(['kind'=>'post', 'status'=>'published'])
            ->select(['id','kind','slug','title','published','excerpt','category','featured']);
    }

    public static function page()
    {
        $posts = self::posts()->orderByDesc('featured')->orderByDesc('published')
            ->orderByDesc('id')->paginate(10);
        abort_if($posts->currentPage() > $posts->lastPage(), 404);
        return $posts;
    }

    public function rss()
    {
        $prefs = Appearance::settings();
        abort_if($prefs['maintenance'], 503);
        abort_if($prefs['mode'] === 'coming-soon', 404);
        $base = rtrim(config('app.url'), '/');
        $xml = new XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('rss');
        $xml->writeAttribute('version', '2.0');
        $xml->startElement('channel');
        $element = static function (string $name, string $value) use ($xml) {
            $xml->writeElement($name, preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value));
        };
        $element('title', $prefs['name']);
        $element('link', $base.'/blog');
        $element('description', $prefs['pages']['blog']['title']);
        foreach (self::posts()->orderByDesc('published')->orderByDesc('id')->limit(20)->get() as $post) {
            $xml->startElement('item');
            $element('title', $post->title);
            $element('link', $base.Writing::url($post));
            $xml->startElement('guid');
            $xml->writeAttribute('isPermaLink', 'false');
            $xml->text($base.'/blog#post-'.$post->id);
            $xml->endElement();
            $element('pubDate', gmdate(DATE_RSS, $post->published));
            if ($post->excerpt !== null) {
                // RSS readers may interpret the decoded description as HTML.
                $element('description', e($post->excerpt));
            }
            $xml->endElement();
        }
        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();
        return response($xml->outputMemory(), 200, ['Content-Type'=>'application/rss+xml; charset=UTF-8']);
    }
}
