<?php

declare(strict_types=1);

/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.4.0-alpha
 * Revision : 34ddc84
 * Description : Registers the application's console routes.
 */

use App\Models\User;
use App\Services\CelestialNames;
use App\Services\ExplorationMissions;
use App\Services\ResearchService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Fleet transitions are also run on a non-overlapping minute schedule; authenticated web requests
 * invoke the same processor so due missions are not dependent solely on scheduler cadence.
 */
Artisan::command('fleets:process', function (ExplorationMissions $missions): void {
    $missions->processDue();
})->purpose('Traiter les missions de flotte arrivées à échéance');

Artisan::command('universes:names-backfill', function (CelestialNames $names): int {
    $generated = $names->backfillMissing();
    $this->info("Noms stellaires générés pour {$generated} systèmes.");

    return 0;
})->purpose('Pré-générer les noms célestes des univers existants');

Schedule::command('fleets:process')->everyMinute()->withoutOverlapping();

Artisan::command('research:process', function (ResearchService $research): void {
    $research->completeDue();
})->purpose('Terminer les recherches échues dans tous les univers');

Schedule::command('research:process')->everyMinute()->withoutOverlapping();

/*
 * Bootstraps the one founder role only when none exists. The broad ordered-row lock serializes competing
 * bootstrap attempts, and the role change plus audit entry are committed together.
 */
Artisan::command('admin:founder {userId}', function (string $userId): int {
    if (! ctype_digit($userId) || (int) $userId < 1) {
        $this->error('L’identifiant du joueur doit être un entier positif.');

        return 1;
    }

    return DB::transaction(function () use ($userId): int {
        User::query()->orderBy('id')->lockForUpdate()->first();
        if (User::query()->where('admin_level', 4)->exists()) {
            $this->error('Un fondateur existe déjà.');

            return 1;
        }

        $user = User::query()->lockForUpdate()->find($userId);
        if (! $user) {
            $this->error('Joueur introuvable.');

            return 1;
        }

        $account = User::query()->where('commander_id', $user->commander_id)->whereNull('universe_id')->lockForUpdate()->firstOrFail();
        $previousLevel = $account->admin_level;
        User::query()->whereKey($account->id)->update(['admin_level' => 4]);
        $user = $account->fresh();
        DB::table('admin_audit_logs')->insert([
            'actor_id' => $user->id,
            'actor_level' => 4,
            'universe_id' => null,
            'target_user_id' => $user->id,
            'action' => 'founder_bootstrap',
            'details' => json_encode(['previous_level' => $previousLevel, 'source' => 'console'], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->info("Fondateur attribué au joueur #{$user->id}.");

        return 0;
    });
})->purpose('Attribuer le premier compte fondateur depuis la console');
