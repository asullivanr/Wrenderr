<?php

namespace App;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

final class Releases
{
    public const RULES = [
        'repository'=>['nullable','string','regex:~^[a-zA-Z0-9][a-zA-Z0-9-]{0,38}/[a-zA-Z0-9][a-zA-Z0-9_.-]{0,99}$~D'],
        'channel'=>'required|in:stable,beta,development,pinned',
        'pinned'=>['exclude_unless:channel,pinned','required','string','max:64','regex:/^\d+\.\d+\.\d+(?:-[a-zA-Z0-9]+(?:[.-][a-zA-Z0-9]+)*)?$/D'],
        'check_hours'=>'required|integer|in:6,24,168',
    ];

    public static function check(bool $force = false): void
    {
        $site = DB::table('installation')->find(1);
        if (!$site->repository || (!$force && time() < $site->attempted_at + 3600*$site->check_hours)) {
            return;
        }
        // Do not hold a database transaction while waiting for GitHub.
        $attempt = time();
        $query = DB::table('installation')->where('id',1)->where('repository',$site->repository)
            ->where('channel',$site->channel)->where('pinned',$site->pinned);
        if (!(clone $query)->where('attempted_at',$site->attempted_at)->update(['attempted_at'=>$attempt])) {
            return;
        }
        $error = 'GitHub could not be reached. Check the repository and network.';
        try {
            $response = Http::accept('application/vnd.github.raw+json')->withUserAgent('Wrenderr')
                ->withoutRedirecting()->connectTimeout(3)->timeout(8)
                ->withOptions(['stream'=>true])->get("https://api.github.com/repos/$site->repository/contents/version.json");
            if ($response->ok()) {
                $error = 'Invalid version file or unavailable selection.';
                $body = $response->toPsrResponse()->getBody();
                $json = '';
                while (!$body->eof() && strlen($json)<=65536) {
                    $chunk = $body->read(8192);
                    if ($chunk==='') {
                        break;
                    }
                    $json .= $chunk;
                }
                if (!$body->eof() || strlen($json)>65536) {
                    throw new \UnexpectedValueException();
                }
                $data = json_decode($json,true,8,JSON_THROW_ON_ERROR);
                $version = $site->channel==='pinned' ? $site->pinned : ($data[$site->channel]??null);
                if (is_string($version) && is_array($data['versions']??null) && in_array($version,$data['versions'],true)
                    && validator(['channel'=>'pinned','pinned'=>$version],['pinned'=>self::RULES['pinned']])->passes()
                    && ($site->channel!=='stable' || !str_contains($version,'-'))) {
                    $error = null;
                }
            }
        } catch (\Throwable) {
            // Never save response bodies, request headers or exception messages.
        }
        $changes = ['check_error'=>$error];
        if (!$error) {
            $changes += ['available'=>$version,'checked_at'=>time()];
        }
        if ($query->where('attempted_at',$attempt)->update($changes)) {
            Activity::record($error ? 'Release check failed':'Release check completed');
        }
    }
}
