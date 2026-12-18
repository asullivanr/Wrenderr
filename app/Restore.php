<?php

namespace App;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use ZipArchive;

final class Restore
{
    private array $warnings = [];
    private array $blocked = [];
    private array $payload = [];
    private array $changes = [];
    private array $original = [];
    private array $columns = [];

    private function row(string $table, array $row): array
    {
        $fields = $this->columns[$table] ??= Schema::getColumnListing($table);
        BackupArchive::check(count($row)===count($fields) && !array_diff($fields,array_keys($row)));
        foreach ($row as $value) {
            BackupArchive::check(is_null($value) || is_string($value) || is_int($value));
        }
        return $row;
    }

    private function settings(array $data): array
    {
        $site = DB::table('installation')->find(1);
        $prefs = json_decode($site->appearance ?? '{}',true);
        $update = [];
        foreach (BackupData::SETTINGS as $group=>$fields) {
            if (isset($data[$group])) {
                BackupArchive::check(!array_diff($fields,array_keys($data[$group])));
                $update += array_intersect_key($data[$group],array_flip($fields));
            }
        }
        if (isset($data['configuration'])) {
            validator($update, Setup::siteRules()+[
                'scan_minutes'=>'required|integer|between:1,1440','expiry_minutes'=>'required|integer|min:0',
            ])->validate();
            $this->warnings[] = 'Site settings will use '.$update['site_name'].' · '.$update['url'].' · '.$update['timezone'].'.';
        }
        if (isset($data['authentication'])) {
            BackupArchive::check(password_get_info($update['password_hash'])['algoName']==='bcrypt');
            $update += ['failures'=>0,'retry_at'=>0];
            $this->warnings[] = 'The archived owner password will replace yours. All devices will sign out.';
        }
        foreach (BackupData::PREFS as $group=>$fields) {
            if (!isset($data[$group])) {
                continue;
            }
            $values = $data[$group];
            BackupArchive::check(!array_diff($fields,array_keys($values)));
            $rules = array_intersect_key(Appearance::rules(),array_flip($fields));
            if ($group==='branding') {
                $rules['colors.*'] = Appearance::rules()['colors.*'];
                foreach (['public_theme','admin_theme'] as $field) {
                    if (!in_array($values[$field],Theme::choices(explode('_',$field)[0]),true)) {
                        $this->warnings[] = 'Missing custom theme. Install it separately or choose the bundled theme.';
                        $values[$field] = 'default';
                    }
                }
                BackupArchive::check(!array_diff_key($values['images'],Appearance::IMAGES));
                foreach ($values['images'] as $image) {
                    BackupArchive::check(isset($this->payload['branding/'.$image]));
                }
            }
            if ($group==='homepage') {
                $rules += array_filter(Appearance::rules(),fn ($k)=>str_starts_with($k,'pages.') || $k==='mode',ARRAY_FILTER_USE_KEY);
                foreach ($values['pages'] as &$page) {
                    foreach ($page['sections'] as $i=>&$section) {
                        $section['position'] ??= $i+1;
                    }
                }
                unset($page,$section);
                $update['homepage'] = $values['mode'];
                $this->warnings[] = 'Homepage mode will be '.$values['mode'].'. Maintenance will be '.($values['maintenance'] ? 'on.' : 'off.');
            }
            validator($values,$rules)->validate();
            $prefs = array_replace($prefs,array_intersect_key($values,array_flip($fields)));
            $update['appearance'] = json_encode($prefs,JSON_THROW_ON_ERROR);
        }
        return $update;
    }

    private function shares(array $data, bool $apply): array
    {
        if (!array_intersect_key($data,array_flip(['metadata','collections','posts','pages','files']))) {
            return [];
        }
        $current = DB::table('shares')->get()->keyBy('id');
        $codes = $ids = $links = $insert = [];
        foreach (['metadata'=>'file','collections'=>'collection'] as $group=>$kind) {
            $rows = $data[$group] ?? $current->where('kind',$kind);
            foreach ($rows as $item) {
                $row = (array)$item;
                $members = $row['members'] ?? [];
                unset($row['members']);
                $this->row('shares',$row);
                $id = $row['id'];
                $code = $row['code'];
                BackupArchive::check(is_int($id) && $id>0 && preg_match('/^[a-f0-9]{20}$/D',$code)
                    && $row['kind']===$kind && in_array($row['visibility'],['private','disabled','password','unlisted'],true)
                    && in_array($row['override'],['inherit','soon','maintenance','both'],true));
                if (isset($ids[$id]) || isset($codes[$code])) {
                    $this->blocked[] = 'Conflicting share IDs. Restore file records and collections together.';
                }
                $ids[$id] = true;
                $codes[$code] = $id;
                if ($row['alias']) {
                    $codes[$row['alias']] = $id;
                }
                if ($kind==='file') {
                    $files[$code] = $id;
                }
                if (!isset($data[$group])) {
                    if ($kind==='file' && isset($this->payload['files/'.$row['path']]) &&
                        $this->payload['files/'.$row['path']]!==$row['digest']) {
                        $this->warnings[] = 'Replacing bytes will block delivery pending review for '.$row['path'];
                    }
                    continue;
                }
                if ($kind==='file') {
                    $entry = 'files/'.$row['path'];
                    $target = BackupArchive::target($entry);
                    $digest = $this->payload[$entry] ?? (is_file($target) ? hash_file('sha256',$target) : null);
                    $row['identity'] = $row['modified'] = null;
                    $row['missing'] = (int) (!$digest || $digest!==$row['digest']);
                    if ($row['missing']) {
                        $this->warnings[] = 'Missing or changed file. Delivery blocked for '.$row['path'];
                    }
                } else {
                    BackupArchive::check($row['path']===null);
                    $links[$id] = $members;
                }
                $insert[] = $row;
            }
        }
        if (!isset($data['collections'])) {
            foreach (DB::table('members')->get() as $pair) {
                $links[$pair->collection][] = $current[$pair->file]->code;
            }
        }
        $pairs = [];
        foreach ($links as $id=>$members) {
            foreach ($members as $code) {
                if (!isset($files[$code])) {
                    $this->blocked[] = 'Missing collection member '.$code.'. Include matching file records.';
                } else {
                    $pairs[] = ['collection'=>$id,'file'=>$files[$code]];
                }
            }
        }
        if ($apply && (isset($data['metadata']) || isset($data['collections']))) {
            DB::table('members')->delete();
            foreach (['metadata'=>'file','collections'=>'collection'] as $group=>$kind) {
                if (isset($data[$group])) {
                    DB::table('shares')->where('kind',$kind)->delete();
                }
            }
            foreach ($insert as $row) {
                DB::table('shares')->insert($row);
            }
            foreach ($pairs as $pair) {
                DB::table('members')->insert($pair);
            }
        }
        return $codes;
    }

    private function writing(array $data, array $codes, bool $apply): void
    {
        if (!array_intersect_key($data,array_flip(['posts','pages','categories','tags','media']))) {
            return;
        }
        $kinds = array_intersect_key(['posts'=>'post','pages'=>'page'],$data);
        $library = collect($data['media'] ?? DB::table('media')->get())->keyBy('token');
        if (isset($data['media'])) {
            foreach ($library as $image) {
                $this->row('media',$image);
                BackupArchive::check(isset($this->payload['media/'.$image['token']]) && in_array($image['mime'],FileStore::IMAGES,true));
            }
        }
        $existing = DB::table('entries')->get()->keyBy(fn ($row)=>$row->kind.'/'.$row->slug);
        $kept = $existing->whereNotIn('kind',array_values($kinds));
        $ids = $kept->pluck('id','id')->all();
        $refs = DB::table('entry_media')->whereIn('entry_id',array_keys($ids))->get()->map(fn ($row)=>(array)$row)->all();
        $insert = $slugs = [];
        $keys = $kept->keys()->flip()->all();
        foreach ($kinds as $group=>$kind) {
            foreach ($data[$group] as $item) {
                $row = $item['entry'];
                $key = $kind.'/'.$row['slug'];
                $id = $row['id'];
                BackupArchive::check($row['kind']===$kind && is_int($id) && $id>0 &&
                    in_array($row['status'],['deleted','published','unlisted','password','draft'],true)
                    && in_array($row['slug'],$item['slugs'],true));
                if (isset($ids[$id])) {
                    $this->blocked[] = 'Conflicting entry IDs. Restore posts and pages together.';
                }
                $ids[$id] = $id;
                $keys[$key] = true;
                $row['category'] = $existing[$key]->category ?? null;
                $row['tags'] = $existing[$key]->tags ?? null;
                $insert[] = $this->row('entries',$row);
                foreach ($item['slugs'] as $slug) {
                    BackupArchive::check((bool)preg_match('/^[a-z0-9-]+$/D',$slug));
                    $slugs[] = ['kind'=>$kind,'slug'=>$slug,'entry_id'=>$id];
                }
                foreach ($item['media'] as $token) {
                    $refs[] = ['entry_id'=>$id,'token'=>$token];
                }
                preg_match_all('/\{\{file:([a-zA-Z0-9_-]+)\}\}/',$row['markdown'],$matches);
                foreach (array_diff($matches[1],array_keys($codes)) as $code) {
                    $this->warnings[] = 'Missing File-bin link '.$code;
                }
            }
        }
        foreach ($refs as $ref) {
            $token = $ref['token'];
            if (($kinds || isset($data['media'])) && (!$library->has($token) || data_get($library[$token],'removed') ||
                (!isset($data['media']) && !is_file(BackupArchive::target('media/'.$token))))) {
                $this->blocked[] = 'Missing referenced image '.$token.'. Include matching media and writing.';
            }
        }
        if ($apply && ($kinds || isset($data['media']))) {
            DB::table('entry_media')->delete();
            DB::table('entry_slugs')->whereIn('kind',array_values($kinds))->delete();
            DB::table('entries')->whereIn('kind',array_values($kinds))->delete();
            if (isset($data['media'])) {
                DB::table('media')->delete();
                foreach ($library as $image) {
                    DB::table('media')->insert($image);
                }
            }
            foreach (['entries'=>$insert,'entry_slugs'=>$slugs,'entry_media'=>$refs] as $table=>$rows) {
                foreach ($rows as $row) {
                    DB::table($table)->insert($row);
                }
            }
        }
        foreach (['categories'=>'category','tags'=>'tags'] as $group=>$field) {
            if (isset($data[$group])) {
                if ($apply) {
                    DB::table('entries')->update([$field=>null]);
                }
                foreach ($data[$group] as $term) {
                    $key = $term['kind'].'/'.$term['slug'];
                    if (!isset($keys[$key])) {
                        $this->warnings[] = "No matching entry for $group on $key.";
                    } elseif ($apply) {
                        DB::table('entries')->where(['kind'=>$term['kind'],'slug'=>$term['slug']])->update([$field=>$term[$field]]);
                    }
                }
            }
        }
    }

    private function installFiles(ZipArchive $zip): void
    {
        foreach ($this->payload as $name=>$digest) {
            $path = BackupArchive::target($name);
            if ($this->original[$name]===$digest) {
                continue;
            }
            $dir = dirname($path);
            if (!is_dir($dir)) {
                BackupArchive::check(mkdir($dir,0750,true));
            }
            $temp = $dir.'/.restore-'.bin2hex(random_bytes(16));
            $saved = null;
            $stream = $zip->getStream($name);
            $out = fopen($temp,'xb');
            try {
                stream_copy_to_stream($stream,$out);
                fclose($stream);
                fclose($out);
                BackupArchive::check(hash_file('sha256',$temp)===$digest);
                if (is_file($path)) {
                    $saved = $temp.'.old';
                    BackupArchive::check(rename($path,$saved));
                }
                $this->changes[$path] = $saved;
                BackupArchive::check(rename($temp,$path));
            } finally {
                if (is_file($temp)) {
                    unlink($temp);
                }
            }
        }
    }

    public function run(string $name, array $groups, ?string $proof=null, ?array $setup=null): array
    {
        $apply = $proof!==null;
        try {
            $result = FileStore::locked(fn () => BackupArchive::read(BackupArchive::path($name),
                function ($zip,$manifest,$all) use ($groups,$apply,$setup,$proof) {
                    BackupArchive::check($groups && !array_diff($groups,array_keys($all)), 'Select only components included in this archive.');
                    $data = array_intersect_key($all,array_flip($groups));
                    foreach ($manifest['checksums'] as $entry=>$hash) {
                        if (isset($data[explode('/',$entry)[0]])) {
                            $this->payload[$entry] = $hash;
                        }
                    }
                    return DB::transaction(function () use ($data,$apply,$setup,$proof,$manifest,$zip) {
                        $fresh = !DB::table('installation')->find(1)->password_hash;
                        abort_unless($fresh===($setup!==null),404);
                        BackupArchive::check(!$fresh || !isset($data['authentication']), 'Choose a new owner password during setup.');
                        $update = $this->settings($data);
                        $codes = $this->shares($data,false);
                        $this->writing($data,$codes,false);
                        foreach ($this->payload as $entry=>$digest) {
                            $path = BackupArchive::target($entry);
                            $this->original[$entry] = is_file($path) ? hash_file('sha256',$path) : null;
                        }
                        foreach (['activity','analytics'] as $table) {
                            foreach ($data[$table] ?? [] as $row) {
                                foreach ($this->row($table,$row) as $column=>$value) {
                                    BackupArchive::check($column==='event'
                                        ? is_string($value) && preg_match('/^[A-Za-z -]{1,80}$/D',$value)
                                        : is_int($value) && $value>=0);
                                }
                            }
                        }
                        $counts = [];
                        foreach ($data as $key=>$items) {
                            $before = match ($key) {
                                'posts','pages'=>DB::table('entries')->where('kind',rtrim($key,'s'))->count(),
                                'collections','metadata'=>DB::table('shares')->where('kind',$key==='metadata'?'file':'collection')->count(),
                                'activity','analytics'=>DB::table($key)->count(),
                                'media'=>DB::table('media')->count(),
                                'categories','tags'=>DB::table('entries')->count(),
                                default=>null,
                            };
                            $counts[$key] = $before===null ? ($key==='files' ? count($items).' paths':'Replace') : "$before → ".count($items);
                        }
                        $summary = ['counts'=>$counts,'warnings'=>array_unique($this->warnings),'blocked'=>array_unique($this->blocked),
                            'created'=>$manifest['created'],'files'=>count($this->payload)];
                        $summary['overwrites'] = count(array_diff_assoc(array_filter($this->original),$this->payload));
                        $current = $fresh ? [] : BackupData::snapshot(array_keys($data))[0];
                        $summary['proof'] = hash('sha256',json_encode([$manifest,array_keys($data),$summary,
                            $this->original,$current],JSON_THROW_ON_ERROR));
                        if ($apply) {
                            BackupArchive::check(!$this->blocked && hash_equals($summary['proof'],$proof),'Archive or dependencies changed. Preview again.');
                            $this->shares($data,true);
                            $this->writing($data,$codes,true);
                            if (isset($data['metadata']) || isset($data['files'])) {
                                $update['scanned_at'] = 0;
                            }
                            if ($update || $setup) {
                                DB::table('installation')->where('id',1)->update($update+($setup??[]));
                            }
                            DB::table('owner_sessions')->delete();
                            DB::table('sessions')->delete();
                            foreach (['activity','analytics'] as $table) {
                                if (isset($data[$table])) {
                                    DB::table($table)->delete();
                                    foreach (array_chunk($data[$table],100) as $batch) {
                                        DB::table($table)->insert($batch);
                                    }
                                }
                            }
                            Activity::record('Backup restored');
                            $this->installFiles($zip);
                        }
                        return $summary;
                    });
                }));
        } catch (\Throwable $error) {
            foreach (array_reverse($this->changes,true) as $path=>$saved) {
                if ($saved) {
                    rename($saved,$path);
                } elseif (is_file($path)) {
                    unlink($path);
                }
            }
            if ($error instanceof ValidationException || $error instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                throw $error;
            }
            throw ValidationException::withMessages(['archive'=>'Restore failed. Check archive data, free space, dependencies and permissions.']);
        }
        foreach (array_filter($this->changes) as $saved) {
            @unlink($saved);
        }
        return $result;
    }
}
