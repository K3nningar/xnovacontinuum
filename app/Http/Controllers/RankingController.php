<?php

namespace App\Http\Controllers;

use App\Services\UniverseRanking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Response;

class RankingController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, UniverseRanking $ranking): Response|RedirectResponse
    {
        $user = $request->user();
        $universe = $user->universe;
        if (! $universe || $universe->status !== 'active') {
            return to_route('dashboard');
        }

        $standings = $ranking->standings($universe->id);
        $perPage = 50;
        $page = min(max(1, $request->integer('page', 1)), max(1, (int) ceil($standings->count() / $perPage)));
        $entries = $standings->slice(($page - 1) * $perPage, $perPage)->values()
            ->map(fn (array $entry): array => [
                'id' => $entry['id'], 'name' => $entry['name'], 'rank' => $entry['rank'],
                'average' => $entry['average'], 'isCurrent' => $entry['id'] === $user->id,
            ]);

        return inertia('Ranking/Index', [
            'universe' => $universe->only('id', 'name'),
            'entries' => new LengthAwarePaginator($entries, $standings->count(), $perPage, $page, ['path' => $request->url()]),
            'current' => $standings->firstWhere('id', $user->id),
        ]);
    }
}
