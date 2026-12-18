<?php

namespace App;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Renderer\HtmlRenderer;

final class Markdown
{
    private static function embedFiles(array $nodes): void
    {
        $references = [];
        $codes = [];
        foreach ($nodes as $node) {
            for ($parent = $node->parent(); $parent; $parent = $parent->parent()) {
                if ($parent instanceof Link || $parent instanceof Image) {
                    continue 2;
                }
            }
            $parts = preg_split('/\{\{file:([a-zA-Z0-9_-]{1,64})\}\}/', $node->getLiteral(), -1, PREG_SPLIT_DELIM_CAPTURE);
            if (count($parts) > 1) {
                $references[] = [$node, $parts];
                for ($i = 1; $i < count($parts); $i += 2) {
                    $codes[] = $parts[$i];
                }
            }
        }
        $cards = app(Delivery::class)->cards($codes);
        foreach ($references as [$node, $parts]) {
            foreach ($parts as $index => $part) {
                if ($index % 2 === 0) {
                    $node->insertBefore(new Text($part));
                } elseif (isset($cards[$part])) {
                    $link = new Link('/f/'.$part, $cards[$part]);
                    $link->data->set('attributes/class', 'file-card');
                    $node->insertBefore($link);
                } else {
                    $node->insertBefore(new Text('[File unavailable]'));
                }
            }
            $node->detach();
        }
    }

    public static function render(string $source, string $mediaRoot): array
    {
        $env = new Environment([
            'html_input'=>'escape', 'allow_unsafe_links'=>false,
            'max_nesting_level'=>30, 'max_delimiters_per_line'=>500,
        ]);
        $env->addExtension(new CommonMarkCoreExtension());
        $env->addExtension(new GithubFlavoredMarkdownExtension());
        $document = (new MarkdownParser($env))->parse($source);
        $images = $references = [];
        foreach ($document->iterator() as $node) {
            if ($node instanceof Image) {
                $images[] = $node;
            } elseif ($node instanceof Text && str_contains($node->getLiteral(), '{{file:')) {
                $references[] = $node;
            }
        }
        self::embedFiles($references);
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
