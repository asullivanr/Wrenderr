<?php

namespace App;

use Illuminate\Support\Facades\DB;

final class Activity
{
    public const METRICS = ['home'=>'Homepage','blog'=>'Blog index','post'=>'Posts','page'=>'Pages',
        'downloads'=>'Downloads','bytes'=>'Bytes requested'];

    public static function record(string $event): void
    {
        DB::table('activity')->insert(['occurred'=>time(),'event'=>$event]);
    }

    public static function count(string $metric, int $bytes = 0): void
    {
        $day = intdiv(time(),86400);
        DB::transaction(function () use ($day,$metric,$bytes) {
            DB::table('analytics')->insertOrIgnore(['day'=>$day]);
            DB::table('analytics')->where('day',$day)->incrementEach([$metric=>1,'bytes'=>$bytes]);
        });
    }

    public static function maintain(): void
    {
        DB::transaction(function () {
            $site = DB::table('installation')->find(1);
            if ($site->activity_days) {
                DB::table('activity')->where('occurred','<',time()-86400*$site->activity_days)->delete();
            }
            if ($site->analytics_days) {
                DB::table('analytics')->where('day','<=',intdiv(time(),86400)-$site->analytics_days)->delete();
            }
            $expired = DB::table('shares as s')->leftJoin('expirations as e','s.id','=','e.share_id')
                ->where('s.trashed',false)->where('s.expires','<=',time())
                ->where(fn ($q)=>$q->whereNull('e.expires')->orWhereColumn('e.expires','!=','s.expires'))
                ->get(['s.id','s.kind','s.expires']);
            foreach ($expired as $item) {
                DB::table('expirations')->updateOrInsert(['share_id'=>$item->id],['expires'=>$item->expires]);
                self::record($item->kind==='file' ? 'File link expired':'Collection link expired');
            }
        });
    }
}
