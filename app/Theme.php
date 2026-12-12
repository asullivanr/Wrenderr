<?php

namespace App;

use Twig\Environment;
use Twig\Extension\SandboxExtension;
use Twig\Loader\ArrayLoader;
use Twig\Sandbox\SecurityPolicy;

final class Theme
{
    private const SLOTS = ['public' => ['hero', 'section', 'article', 'footer'], 'admin' => ['heading', 'footer']];

    public static function choices(string $area): array
    {
        $names = ['default'];
        $root = "/themes/$area";
        if (realpath($root) !== $root || !is_dir($root)) {
            return $names;
        }
        foreach (scandir($root) ?: [] as $name) {
            if (preg_match('/^[a-z][a-z0-9_-]{0,47}$/D', $name) && $name !== 'default'
                && is_dir("$root/$name") && realpath("$root/$name") === "$root/$name") {
                $names[] = $name;
            }
        }
        return $names;
    }

    public static function render(string $area, string $name, string $slot, array $data): string
    {
        if (!in_array($slot, self::SLOTS[$area] ?? [], true)) {
            throw new \InvalidArgumentException('Unknown template slot');
        }
        $path = "/themes/$area/$name/$slot.twig";
        if ($name !== 'default' && in_array($name, self::choices($area), true)
            && realpath($path) === $path && is_file($path) && filesize($path) <= 16384) {
            try {
                return self::compile(file_get_contents($path), $data);
            } catch (\Throwable) {
                // A broken theme must never lock the owner out or reveal its source.
            }
        }
        return self::compile(file_get_contents(resource_path("themes/$area/$slot.twig")), $data);
    }

    private static function compile(string $source, array $data): string
    {
        // Only scalar substitutions and simple conditions. Exclude arbitrary expressions,
        // includes and unbounded iteration even before Twig's sandbox runs.
        $literal = preg_replace('/\{\{\s*\w+\s*(?:\|\s*(?:upper|lower)\s*)?\}\}|\{%\s*(?:if\s+\w+|else|endif)\s*%\}/', '', $source);
        if (str_contains($literal, '{') || str_contains($literal, '}')) {
            throw new \UnexpectedValueException();
        }
        $twig = new Environment(new ArrayLoader(['slot' => $source]), ['autoescape' => 'html', 'strict_variables' => true]);
        $policy = new SecurityPolicy(['if'], ['escape', 'upper', 'lower'], [], [], []);
        $twig->addExtension(new SandboxExtension($policy, true));
        $html = $twig->render('slot', $data);
        // Sandbox policies govern Twig, not literal HTML. Rebuild balanced fragments
        // from a small vocabulary with no attributes, scripts or Alpine directives.
        $stack = [];
        foreach (preg_split('~(<[^>]*>)~', $html, -1, PREG_SPLIT_DELIM_CAPTURE) as $part) {
            if (!str_contains($part, '<')) {
                continue;
            }
            if (!preg_match('~^<(/?)(h1|h2|p|strong|em|small|span|div|blockquote|mark|br)>$~D', $part, $tag)) {
                throw new \UnexpectedValueException();
            }
            if ($tag[1] === '/') {
                if (array_pop($stack) !== $tag[2]) {
                    throw new \UnexpectedValueException();
                }
            } elseif ($tag[2] !== 'br') {
                $stack[] = $tag[2];
            }
        }
        if ($stack || trim($html) === '') {
            throw new \UnexpectedValueException();
        }
        return $html;
    }
}

