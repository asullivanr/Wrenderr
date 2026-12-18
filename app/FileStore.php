<?php

namespace App;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class FileStore
{
    public const IMAGES = ['image/png','image/jpeg','image/webp','image/gif'];

    public static function ready(): bool
    {
        return !is_link('/files/.wrenderr')
            && @file_get_contents('/files/.wrenderr') === getenv('WRENDERR_INSTANCE').':files';
    }

    public static function locked(callable $task)
    {
        $lock = fopen('/tmp/wrenderr-files.lock', 'r');
        try {
            abort_unless(flock($lock, LOCK_EX) && self::ready(), 503);
            return $task();
        } finally {
            fclose($lock);
        }
    }

    public static function valid(string $part): bool
    {
        return $part !== '' && mb_check_encoding($part, 'UTF-8')
            && !preg_match('~^\.|[\\\\/:\x00-\x1f<>?"*|]|[ .]$~D', $part)
            && strlen($part) <= 255;
    }

    private static function target(?string $folder, string $name, ?string $current = null): string
    {
        $base = '/files';
        foreach ($folder ? explode('/', $folder) : [] as $part) {
            if (!self::valid($part)) {
                throw ValidationException::withMessages(['folder'=>'Use plain folder names separated by forward slashes.']);
            }
            $base .= '/'.$part;
            if (is_link($base) || (!is_dir($base) && !@mkdir($base, 0750)) || realpath($base) !== $base) {
                throw ValidationException::withMessages(['folder'=>'Cannot use this folder. Check the storage path and permissions.']);
            }
        }
        if (!self::valid($name)) {
            throw ValidationException::withMessages(['name'=>'Choose a portable filename without a leading dot or special path characters.']);
        }
        $stem = pathinfo($name, PATHINFO_FILENAME);
        $extension = substr($name, strlen($stem));
        for ($i = 1; $i <= 10000; $i++) {
            $candidate = $i === 1 ? $name : "$stem ($i)$extension";
            $path = "$base/$candidate";
            $relative = substr($path, 7);
            if ($current === $relative || (!file_exists($path) && !is_link($path)
                && !DB::table('shares')->where('path', $relative)->exists())) {
                return $relative;
            }
        }
        throw ValidationException::withMessages(['name'=>'Choose another filename.']);
    }

    private static function regular(string $path): bool
    {
        return realpath($path) === $path && is_file($path) && is_readable($path) && fileinode($path) !== false
            && stat($path)['nlink'] === 1;
    }

    private static function metadata(string $relative): array
    {
        $path = '/files/'.$relative;
        clearstatcache(true);
        abort_unless(self::regular($path), 404);
        $stat = stat($path);
        $digest = hash_file('sha256', $path);
        abort_unless($digest, 503);
        return [
            'path'=>$relative, 'name'=>basename($path), 'bytes'=>$stat['size'],
            'identity'=>$stat['dev'].':'.$stat['ino'], 'modified'=>$stat['mtime'],
            'digest'=>$digest, 'mime'=>mime_content_type($path) ?: 'application/octet-stream', 'missing'=>false,
        ];
    }

    public static function open(object $item)
    {
        clearstatcache(true);
        $path = '/files/'.$item->path;
        abort_unless(self::ready() && self::regular($path), 404);
        $stream = fopen($path, 'rb');
        $hash = hash_init('sha256');
        hash_update_stream($hash, $stream);
        abort_unless(hash_equals($item->digest, hash_final($hash)) && rewind($stream), 404);
        return $stream;
    }

    public static function upload(UploadedFile $file, ?string $folder, ?object $replace = null): array
    {
        $relative = $replace->path ?? self::target($folder, $file->getClientOriginalName());
        $path = '/files/'.$relative;
        $temp = '.upload-'.bin2hex(random_bytes(16));
        $file->move('/files', $temp);
        try {
            if ($replace) {
                // Never overwrite an externally changed or missing file on a stale edit.
                fclose(self::open($replace));
                abort_unless(rename('/files/'.$temp, $path), 503);
            } else {
                abort_unless(!file_exists($path) && !is_link($path) && rename('/files/'.$temp, $path), 409);
            }
        } finally {
            if (is_file('/files/'.$temp)) {
                unlink('/files/'.$temp);
            }
        }
        return self::metadata($relative);
    }

    public static function relocate(object $item, ?string $folder, string $name): array
    {
        fclose(self::open($item));
        $relative = self::target($folder, $name, $item->path);
        if ($relative === $item->path) {
            return [];
        }
        abort_unless(rename('/files/'.$item->path, '/files/'.$relative), 503);
        return self::metadata($relative);
    }

    public static function scan(bool $incremental = false): bool
    {
        try {
            self::locked(function () use ($incremental) {
                $found = [];
                $stored = DB::table('shares')->where('kind','file')->get()->keyBy('path');
                $previous = DB::table('installation')->where('id',1)->value('scanned_at');
                $tree = new \RecursiveDirectoryIterator('/files', \FilesystemIterator::SKIP_DOTS);
                $filtered = new \RecursiveCallbackFilterIterator($tree,
                    fn ($entry) => !$entry->isLink() && self::valid($entry->getFilename()));
                foreach (new \RecursiveIteratorIterator($filtered) as $entry) {
                    $path = $entry->getPathname();
                    if (self::regular($path)) {
                        $relative = substr($path, 7);
                        $known = $stored->get($relative);
                        $stat = stat($path);
                        // Scheduled checks avoid rereading stable large files. Manual scans
                        // and every actual delivery still verify the full digest.
                        if ($incremental && $known && !$known->missing && $stat['ctime'] < $previous
                            && $known->modified === $stat['mtime'] && $known->bytes === $stat['size']
                            && $known->identity === $stat['dev'].':'.$stat['ino']) {
                            $found[$relative] = false;
                            continue;
                        }
                        $found[$relative] = self::metadata($relative);
                    }
                }
                abort_unless(self::ready(), 503);
                DB::transaction(function () use ($found,$stored) {
                    $gone = $stored->reject(fn ($row) => isset($found[$row->path]));
                    foreach ($found as $path=>$data) {
                        if ($stored->get($path)?->trashed || $data === false) {
                            continue;
                        }
                        $row = $stored->get($path);
                        if (!$row) {
                            $matches = $gone->where('trashed',false)->where('identity', $data['identity'])->where('digest', $data['digest']);
                            if ($matches->count() === 1) {
                                $row = $matches->first();
                                $gone->forget($row->path);
                            }
                        }
                        if (!$row) {
                            DB::table('shares')->insert($data + ['code'=>bin2hex(random_bytes(10)), 'pending'=>true]);
                        } else {
                            if ($data['digest'] !== $row->digest) {
                                $data += ['pending'=>true, 'visibility'=>'private', 'password_hash'=>null];
                            }
                            DB::table('shares')->where('id',$row->id)->update($data);
                        }
                    }
                    foreach ($gone as $row) {
                        DB::table('shares')->where('id',$row->id)->update(['missing'=>true]);
                    }
                    Activity::record('Storage scanned');
                    DB::table('installation')->where('id',1)->update(['scanned_at'=>time(),'scan_failed'=>false]);
                });
            });
            return true;
        } catch (\Throwable) {
            DB::table('installation')->where('id',1)->update(['scan_failed'=>true]);
            Activity::record('Storage scan failed');
            return false;
        }
    }
}
