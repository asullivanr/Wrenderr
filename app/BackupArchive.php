<?php

namespace App;

use Illuminate\Validation\ValidationException;
use ZipArchive;

final class BackupArchive
{
    public const VERSION = '0.9.0-alpha.1';
    private const MAX_JSON = 8388608;
    private const MAX_BYTES = 107374182400;

    public static function check(bool $ok, string $message = 'Invalid or damaged backup. Check the manifest, contents and checksums.'): void
    {
        if (!$ok) {
            throw ValidationException::withMessages(['archive'=>$message]);
        }
    }

    public static function mount(string $root): void
    {
        self::check(!is_link("/$root/.wrenderr") &&
            @file_get_contents("/$root/.wrenderr") === getenv('WRENDERR_INSTANCE').':'.$root,
            "Check the /$root mount and its marker.");
    }

    public static function path(string $name): string
    {
        self::mount('backups');
        $path = '/backups/'.$name;
        self::check((bool) preg_match('/^[a-zA-Z0-9_-][a-zA-Z0-9_.-]{0,180}\.zip$/D',$name)
            && is_file($path) && realpath($path)===$path && stat($path)['nlink']===1, 'Choose a ZIP from the backup directory.');
        return $path;
    }

    // Never extract ZIP paths. Validate every segment, including existing parents.
    public static function target(string $name): string
    {
        $parts = explode('/', $name);
        $root = array_shift($parts);
        self::check(match ($root) {
            'branding' => preg_match('~^branding/[a-f0-9]{48}\.(jpg|jpeg|png|webp)$~D',$name)===1,
            'media' => preg_match('~^media/[a-f0-9]{32}$~D',$name)===1,
            'logs' => $name==='logs/application.log',
            'files' => count($parts)>0,
            default => false,
        });
        self::mount($root);
        $path = '/'.$root;
        foreach ($parts as $i=>$part) {
            self::check(FileStore::valid($part));
            $path .= '/'.$part;
            self::check(!is_link($path) && (!file_exists($path) || (realpath($path)===$path &&
                ($i===array_key_last($parts) ? is_file($path) && stat($path)['nlink']===1 : is_dir($path)))),
                'Unsafe or conflicting storage path.');
        }
        return $path;
    }

    public static function create(array $groups, string $prefix): string
    {
        self::mount('backups');
        $name = $prefix.'-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(8)).'.zip';
        $temp = '/backups/.'.$name.'.part';
        $zip = new ZipArchive();
        try {
            self::check($zip->open($temp, ZipArchive::CREATE | ZipArchive::EXCL)===true);
            [$data,$files] = \Illuminate\Support\Facades\DB::transaction(fn () => BackupData::snapshot($groups));
            $json = json_encode($data, JSON_THROW_ON_ERROR);
            self::check(strlen($json)<=self::MAX_JSON && $zip->addFromString('data.json',$json),
                'Structured data exceeds the 8 MiB limit or cannot be written.');
            $checks = ['data.json'=>hash('sha256',$json)];
            foreach ($files as $entry=>$expected) {
                $path = self::target($entry);
                $digest = hash_file('sha256',$path);
                self::check($digest && (!$expected || $expected===$digest) && $zip->addFile($path,$entry),
                    'Stored files changed. Rescan and review before backing up.');
                $checks[$entry] = $digest;
            }
            $manifest = ['application'=>'Wrenderr','version'=>self::VERSION,'format'=>1,
                'created'=>gmdate(DATE_ATOM),'components'=>$groups,'checksums'=>$checks];
            self::check($zip->addFromString('manifest.json',json_encode($manifest,JSON_THROW_ON_ERROR)) && $zip->close());
            // libzip reads source files at close. Verify the finished archive before publishing it.
            self::read($temp, fn () => true);
            self::mount('backups');
            self::check(rename($temp,'/backups/'.$name));
            \Illuminate\Support\Facades\DB::table('installation')->where('id',1)->update(['backup_at'=>time()]);
            Activity::record($prefix==='manual' ? 'Backup created':'Scheduled backup created');
            return $name;
        } finally {
            unset($zip);
            if (is_file($temp)) {
                unlink($temp);
            }
        }
    }

    private static function json(ZipArchive $zip, string $name): array
    {
        $stat = $zip->statName($name);
        self::check($stat && $stat['size']<=self::MAX_JSON);
        $value = json_decode($zip->getFromName($name),true,32);
        self::check(is_array($value));
        return $value;
    }

    public static function read(string $path, callable $use)
    {
        $zip = new ZipArchive();
        self::check($zip->open($path,ZipArchive::RDONLY | ZipArchive::CHECKCONS)===true);
        try {
            $manifest = self::json($zip,'manifest.json');
            self::check(($manifest['application']??null)==='Wrenderr' && ($manifest['format']??null)===1 &&
                in_array($manifest['version']??null,[self::VERSION,'0.8.0-alpha.1','0.7.0-alpha.1'],true), 'Unsupported application or archive version.');
            $groups = $manifest['components']??null;
            $checks = $manifest['checksums']??null;
            self::check(is_array($groups) && array_is_list($groups) && $groups && !array_diff($groups,array_keys(BackupData::GROUPS))
                && is_array($checks) && isset($checks['data.json']) && $zip->numFiles===count($checks)+1
                && is_string($manifest['created']??null) && strtotime($manifest['created'])!==false);
            $total = 0;
            foreach ($checks as $name=>$digest) {
                $stat = $zip->statName($name);
                self::check($stat && ($total += $stat['size'])<=self::MAX_BYTES && $name!=='manifest.json');
                if ($name!=='data.json') {
                    self::check(in_array(explode('/',$name)[0],$groups,true));
                    self::target($name);
                }
                $stream = $zip->getStream($name);
                self::check((bool)$stream);
                $hash = hash_init('sha256');
                $size = hash_update_stream($hash,$stream);
                fclose($stream);
                self::check($size===$stat['size'] && hash_final($hash)===$digest);
            }
            $data = self::json($zip,'data.json');
            self::check(array_keys($data)===$groups);
            // Require a one-to-one match between binary payloads and their declared records.
            $expected = ['data.json'=>true];
            foreach ($data as $group=>$items) {
                self::check(is_array($items));
                $paths = match ($group) {
                    'media'=>array_column($items,'token'),
                    'branding'=>array_values($items['images'] ?? []),
                    'files','logs'=>$items,
                    default=>[],
                };
                foreach ($paths as $part) {
                    self::check(is_string($part));
                    $expected[$group.'/'.$part] = true;
                }
            }
            self::check(!array_diff_key($expected,$checks) && !array_diff_key($checks,$expected));
            return $use($zip,$manifest,$data);
        } finally {
            $zip->close();
        }
    }
}
