<?php

namespace App;

use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

final class Setup
{
    public const MODES = [
        'coming-soon' => 'Coming soon',
        'welcome' => 'Welcome',
        'blog' => 'Blog',
        'personal' => 'Personal landing',
    ];

    private function checkPending(): void
    {
        abort_unless(DB::table('installation')->where('id', 1)->whereNull('password_hash')->exists(), 404);
    }

    public function show()
    {
        $this->checkPending();
        return view('setup', ['zones' => DateTimeZone::listIdentifiers(), 'modes' => self::MODES]);
    }

    public function authorize(Request $request): void
    {
        $this->checkPending();
        $secret = @file_get_contents('/config/setup.token');
        $token = $request->post('setup_token');
        abort_unless($secret && is_string($token) && hash_equals($secret, $token), 403);
    }

    public static function siteRules(): array
    {
        return [
            'site_name' => ['required', 'string', 'max:120'],
            'url' => ['required', 'url:http,https', 'max:2048', 'regex:~^https?://[^/@?#\s]+/?$~i'],
            'timezone' => ['required', Rule::in(DateTimeZone::listIdentifiers())],
        ];
    }

    public function store(Request $request)
    {
        $this->authorize($request);
        $groups = $request->boolean('restore') ? $request->session()->get('restore.groups',[]) : [];
        $rules = in_array('configuration',$groups,true) ? [] : self::siteRules();
        if (!in_array('homepage',$groups,true)) {
            $rules['homepage'] = ['required', Rule::in(array_keys(self::MODES))];
        }
        $data = $request->validate($rules+[
            'password' => ['required', 'string', 'min:12', 'confirmed', 'max:72',
                function ($name, $value, $fail) {
                    if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
                        $fail('Use at most 72 bytes and no null characters.');
                    }
                }],
        ]);
        $data['password_hash'] = Hash::make($data['password']);
        unset($data['password']);
        // Only one submission can claim the singleton, even with concurrent requests.
        if ($request->boolean('restore')) {
            Backups::confirm($request,$data);
        } else {
            $changed = DB::table('installation')->where('id', 1)->whereNull('password_hash')->update($data);
            abort_unless($changed === 1, 404);
        }
        Activity::record('Setup completed');
        @unlink('/config/setup.token');
        $request->session()->invalidate();
        return view('complete');
    }
}

