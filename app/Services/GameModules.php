<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class GameModules
{
    public const EXTENSIONS = ['ground_command', 'world_of_wonders', 'trading_aces', 'imperial_fleet'];

    private const EXTENSION_ELEMENTS = [
        216 => 'imperial_fleet', 217 => 'imperial_fleet', 409 => 'imperial_fleet',
        609 => 'imperial_fleet', 614 => 'imperial_fleet', 615 => 'imperial_fleet',
        616 => 'trading_aces',
    ];

    public function extensionEnabled(string $extension, ?int $universeId = null): bool
    {
        return in_array($extension, self::EXTENSIONS, true)
            && ($this->overrides($universeId)["extension.$extension"] ?? true);
    }

    public function elementEnabled(int $code, ?int $universeId = null): bool
    {
        $extension = self::EXTENSION_ELEMENTS[$code] ?? null;

        return $extension === null || $this->extensionEnabled($extension, $universeId);
    }

    public function enabled(string $module, ?int $universeId = null): bool
    {
        if (! is_bool(config("modules.$module.enabled"))) {
            return false;
        }

        return $this->overrides($universeId)["module.$module"] ?? config("modules.$module.enabled");
    }

    public function officerEnabled(int $code, ?int $universeId = null): bool
    {
        return $this->enabled('officers', $universeId) && $this->officerConfigured($code, $universeId)
            && $this->elementEnabled($code, $universeId);
    }

    public function officerConfigured(int $code, ?int $universeId = null): bool
    {
        return $this->overrides($universeId)["officer.$code"]
            ?? ! in_array((string) $code, array_map('strval', config('modules.officers.disabled', [])), true);
    }

    public function officerRequirementMet(int $code, int $level, int $required = 1, ?int $universeId = null): bool
    {
        return ! $this->officerEnabled($code, $universeId) || $level >= $required;
    }

    public function forgetOverrides(): void
    {
        request()->attributes->remove('game_module_overrides');
    }

    private function overrides(?int $universeId): array
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return $this->loadOverrides($universeId);
        }

        $request = request();
        $cache = $request->attributes->get('game_module_overrides', []);
        $key = $universeId ?? 'global';
        if (! array_key_exists($key, $cache)) {
            $cache[$key] = $this->loadOverrides($universeId);
            $request->attributes->set('game_module_overrides', $cache);
        }

        return $cache[$key];
    }

    private function loadOverrides(?int $universeId): array
    {
        $global = DB::table('game_module_settings')->pluck('enabled', 'key')
            ->map(fn ($enabled): bool => (bool) $enabled)->all();

        if ($universeId === null) {
            return $global;
        }

        $universe = DB::table('universe_module_settings')->where('universe_id', $universeId)->pluck('enabled', 'key')
            ->map(fn ($enabled): bool => (bool) $enabled)->all();

        return array_replace($global, $universe);
    }
}
