<?php

namespace App;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

final class Access
{
    public function handle(Request $request, Closure $next)
    {
        if (preg_match('~^/(blog|pages)/[a-z0-9-]+(/media/[a-f0-9]{32})?$~D',$request->getPathInfo(),$parts)
            && ($request->isMethod('get') || $request->isMethod('head')
                || ($request->isMethod('post') && !isset($parts[2])))) {
            if (getenv('WRENDERR_ACCESS') === 'pangolin') {
                URL::forceScheme('https');
            }
            return $next($request);
        }
        // Share routes have their own authorization. Never exempt an admin prefix.
        if (preg_match('~^/(f|d|raw|preview)/[a-zA-Z0-9_-]{1,64}(?:/[0-9]+)?$~D', $request->getPathInfo(), $match)
            && ($request->isMethod('get') || $request->isMethod('head')
                || ($request->isMethod('post') && in_array($match[1], ['f','d'],true)))) {
            if (getenv('WRENDERR_ACCESS') === 'pangolin') {
                URL::forceScheme('https');
            }
            return $next($request);
        }
        if (in_array($request->method(), ['GET', 'HEAD'], true) &&
            in_array($request->getPathInfo(), ['/', '/blog', '/rss.xml', '/health', '/palette.css',
                '/branding/logo', '/branding/avatar', '/branding/background', '/branding/icon'], true)) {
            return $next($request);
        }

        $mode = getenv('WRENDERR_ACCESS');
        if ($mode === 'pangolin') {
            $secret = trim((string) @file_get_contents('/config/proxy.key'));
            $user = getenv('WRENDERR_PROXY_USER');
            abort_unless(
                preg_match('/^[a-f0-9]{64}$/D', $secret)
                && hash_equals($secret, (string) $request->header('X-Wrenderr-Proxy'))
                && $user !== false && $user !== '' && $request->header('Remote-User') === $user,
                403
            );
            URL::forceScheme('https');
        } else {
            abort_unless($mode === 'local', 403);
        }

        return $next($request);
    }
}
