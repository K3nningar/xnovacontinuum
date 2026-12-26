<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class SiteBranding
{
    public const DEFAULT_TITLE = 'XNOVA';

    public function title(): string
    {
        return DB::table('site_settings')->where('key', 'brand_title')->value('value') ?? self::DEFAULT_TITLE;
    }

    public function subtitle(): string
    {
        return DB::table('site_settings')->where('key', 'brand_subtitle')->value('value') ?? '';
    }

    public function update(string $title, string $subtitle): void
    {
        DB::table('site_settings')->upsert([
            ['key' => 'brand_title', 'value' => $title, 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'brand_subtitle', 'value' => $subtitle, 'created_at' => now(), 'updated_at' => now()],
        ], ['key'], ['value', 'updated_at']);
    }
}
