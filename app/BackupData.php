<?php

namespace App;

use Illuminate\Support\Facades\DB;

final class BackupData
{
    public const GROUPS = [
        'configuration'=>'Site and sharing settings', 'branding'=>'Branding and theme choices',
        'navigation'=>'Navigation and footer', 'homepage'=>'Homepage and maintenance',
        'posts'=>'Posts', 'pages'=>'Pages', 'categories'=>'Categories', 'tags'=>'Writing tags',
        'media'=>'Media library and images', 'metadata'=>'File records and limits',
        'collections'=>'Collections and membership', 'files'=>'Physical File-bin copies',
        'activity'=>'Activity logs', 'analytics'=>'Anonymous counters', 'logs'=>'Application error log', 'authentication'=>'Owner password hash',
    ];
    public const SETTINGS = [
        'configuration'=>['site_name','url','timezone','scan_minutes','expiry_minutes'],
        'authentication'=>['password_hash'],
    ];
    public const PREFS = [
        'branding'=>['heading','body','colors','images','public_theme','admin_theme'],
        'navigation'=>['navigation','footer','footer_links'],
        'homepage'=>['pages','launch','maintenance','notice','disable_soon','disable_maintenance'],
    ];

    public static function snapshot(array $groups): array
    {
        $site = (array)DB::table('installation')->find(1);
        BackupArchive::check((bool)$site['password_hash']);
        $prefs = Appearance::settings();
        $files = $data = [];
        foreach ($groups as $key) {
            if (isset(self::SETTINGS[$key])) {
                $data[$key] = array_intersect_key($site,array_flip(self::SETTINGS[$key]));
            } elseif (isset(self::PREFS[$key])) {
                $data[$key] = array_intersect_key($prefs,array_flip(self::PREFS[$key]));
                if ($key==='homepage') {
                    $data[$key]['mode'] = $site['homepage'];
                } elseif ($key==='branding') {
                    foreach ($prefs['images'] as $image) {
                        $files['branding/'.$image] = null;
                    }
                }
            } elseif (in_array($key,['posts','pages'],true)) {
                $kind = $key==='posts' ? 'post':'page';
                $rows = DB::table('entries')->where('kind',$kind)->get()->keyBy('id');
                $slugs = DB::table('entry_slugs')->where('kind',$kind)->get()->groupBy('entry_id');
                $refs = DB::table('entry_media')->get()->groupBy('entry_id');
                $data[$key] = [];
                foreach ($rows as $id=>$row) {
                    unset($row->category,$row->tags);
                    $data[$key][] = ['entry'=>$row,'slugs'=>$slugs->get($id,collect())->pluck('slug'),
                        'media'=>$refs->get($id,collect())->pluck('token')];
                }
            } elseif ($key==='categories' || $key==='tags') {
                $field = $key==='categories' ? 'category':'tags';
                $data[$key] = DB::table('entries')->get(['kind','slug',$field])->all();
            } elseif ($key==='media') {
                $data[$key] = DB::table('media')->get()->all();
                foreach ($data[$key] as $image) {
                    $files['media/'.$image->token] = null;
                }
            } elseif ($key==='files') {
                $data[$key] = [];
                foreach (DB::table('shares')->where(['kind'=>'file','missing'=>false])->get() as $row) {
                    $files['files/'.$row->path] = $row->digest;
                    $data[$key][] = $row->path;
                }
            } elseif ($key==='metadata') {
                $data[$key] = DB::table('shares')->where('kind','file')->get()->all();
            } elseif ($key==='collections') {
                $data[$key] = DB::table('shares')->where('kind','collection')->get()->all();
                foreach ($data[$key] as $row) {
                    $row->members = DB::table('members')->join('shares','shares.id','=','members.file')
                        ->where('collection',$row->id)->pluck('shares.code')->all();
                }
            } elseif ($key==='activity' || $key==='analytics') {
                $data[$key] = DB::table($key)->get()->all();
            } elseif ($key==='logs') {
                $data[$key] = [];
                if (is_file('/logs/application.log')) {
                    $data[$key][] = 'application.log';
                    $files['logs/application.log'] = null;
                }
            }
        }
        return [$data,$files];
    }
}
