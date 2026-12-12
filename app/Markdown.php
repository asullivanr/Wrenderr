<?php

namespace App;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Renderer\HtmlRenderer;

final class Markdown
{
    public static function render(string $source, string $mediaRoot): array
    {
        $env = new Environment([
            'html_input'=>'escape', 'allow_unsafe_links'=>false,
            'max_nesting_level'=>30, 'max_delimiters_per_line'=>500,
        ]);
        $env->addExtension(new CommonMarkCoreExtension());
        $env->addExtension(new GithubFlavoredMarkdownExtension());
        $document = (new MarkdownParser($env))->parse($source);
        $images = [];
        foreach ($document->iterator() as $node) {
            if ($node instanceof Image) {
                $images[] = $node;
            }
        }
        $tokens = [];
        foreach ($images as $image) {
            // Imported image URLs must not trigger requests to share or owner endpoints.
            if (!preg_match('/^media:([a-f0-9]{32})$/D', $image->getUrl(), $match)) {
                $image->replaceWith(new Text('[Image omitted. Insert an image from Media.]'));
                continue;
            }
            $tokens[$match[1]] = true;
            $image->setUrl($mediaRoot.$match[1]);
        }
        return [
            'html'=>(string) (new HtmlRenderer($env))->renderDocument($document),
            'tokens'=>array_keys($tokens),
        ];
    }
}
