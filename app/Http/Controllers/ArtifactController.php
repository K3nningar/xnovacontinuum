<?php

namespace App\Http\Controllers;

use App\Services\ArtifactExcavation;
use App\Services\ExplorationMissions;
use App\Services\GameModules;
use App\Services\PlanetEconomy;
use App\Services\UnitProductionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Response;

class ArtifactController extends Controller
{
    public function index(Request $request, ArtifactExcavation $excavation, UnitProductionService $production): Response
    {
        $user = $request->user();
        abort_if($user->universe_id === null, 404);
        $holding = DB::table('artifact_holdings')->where('commander_id', $user->commander_id)->first();
        $enabled = app(GameModules::class)->extensionEnabled('world_of_wonders', $user->universe_id);
        $lastDraw = DB::table('artifact_draws')->where('commander_id', $user->commander_id)->value('drawn_on');

        return inertia('Artifacts/Index', [
            'enabled' => $enabled,
            'hasExcavator' => $enabled && $excavation->hasExcavator($user),
            'holding' => $holding && (int) $holding->user_id === (int) $user->id ? $holding->artifact_key : null,
            'heldElsewhere' => $holding && (int) $holding->user_id !== (int) $user->id,
            'drawnToday' => $lastDraw === now('UTC')->toDateString(),
            'result' => $request->session()->get('artifactResult'),
            'effects' => DB::table('artifact_effects')->where('user_id', $user->id)->where('universe_id', $user->universe_id)->orderBy('id')->get(['artifact_key', 'target']),
            'fleets' => $user->fleets()->where('universe_id', $user->universe_id)->where('status', 'outbound')
                ->whereNotNull('target_position')->where('mission', '!=', 'moon_building')->where('arrives_at', '>', now())
                ->orderBy('arrives_at')->get(['id', 'mission', 'target_galaxy', 'target_system', 'target_position', 'arrives_at']),
            'ships' => $enabled ? $excavation->eligibleShips($user, $production) : [],
        ]);
    }

    public function draw(Request $request, ArtifactExcavation $excavation): RedirectResponse
    {
        $artifact = $excavation->draw($request->user());

        return to_route('artifacts.index')->with('artifactResult', $artifact ?? 'nothing');
    }

    public function activate(Request $request, ArtifactExcavation $excavation, PlanetEconomy $economy, ExplorationMissions $missions, UnitProductionService $production): RedirectResponse
    {
        $data = $request->validate(['fleet' => ['nullable', 'integer', 'min:1'], 'ship' => ['nullable', 'string', 'max:64']]);
        $excavation->useArtifact($request->user(), $data['fleet'] ?? null, $data['ship'] ?? null, $economy, $missions, $production);

        return to_route('artifacts.index')->with('artifactResult', 'used');
    }
}
