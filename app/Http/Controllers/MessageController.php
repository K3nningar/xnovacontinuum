<?php

declare(strict_types=1);

/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.6.0-alpha
 * Revision : ca395f1
 * Description : Handles private messages between players.
 */

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Response;

class MessageController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_if($user->universe_id === null, 403);

        $player = $request->filled('player')
            ? User::query()->where('universe_id', $user->universe_id)->whereKey($request->query('player'))->where('id', '!=', $user->id)->firstOrFail(['id', 'name'])
            : null;

        $conversations = User::query()
            ->where('universe_id', $user->universe_id)
            ->where('id', '!=', $user->id)
            ->whereExists(function ($query) use ($user): void {
                $query->selectRaw('1')->from('player_messages')
                    ->where('universe_id', $user->universe_id)
                    ->where(function ($query) use ($user): void {
                        $query->where(fn ($query) => $query->where('sender_id', $user->id)->whereColumn('recipient_id', 'users.id'))
                            ->orWhere(fn ($query) => $query->where('recipient_id', $user->id)->whereColumn('sender_id', 'users.id'));
                    });
            })
            ->select(['id', 'name'])
            ->selectSub(DB::table('player_messages')->select('id')->where('universe_id', $user->universe_id)
                ->where(fn ($query) => $query->where(fn ($query) => $query->where('sender_id', $user->id)->whereColumn('recipient_id', 'users.id'))
                    ->orWhere(fn ($query) => $query->where('recipient_id', $user->id)->whereColumn('sender_id', 'users.id')))
                ->orderByDesc('id')->limit(1), 'last_message_id')
            ->selectSub(DB::table('player_messages')->selectRaw('count(*)')->where('universe_id', $user->universe_id)
                ->where('recipient_id', $user->id)->whereColumn('sender_id', 'users.id')->whereNull('read_at'), 'unread_count')
            ->orderByDesc('last_message_id')->get();

        $messages = $player ? DB::table('player_messages')
            ->where('universe_id', $user->universe_id)
            ->where(fn ($query) => $query->where(fn ($query) => $query->where('sender_id', $user->id)->where('recipient_id', $player->id))
                ->orWhere(fn ($query) => $query->where('sender_id', $player->id)->where('recipient_id', $user->id)))
            ->orderByDesc('id')->simplePaginate(50, ['id', 'sender_id', 'body', 'created_at'], 'page')
            ->appends(['player' => $player->id]) : null;

        return inertia('Messages/Index', compact('player', 'conversations', 'messages'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->universe_id === null, 403);
        $data = $request->validate([
            'recipient' => ['required_without:recipient_id', 'nullable', 'string', 'max:255'],
            'recipient_id' => ['nullable', 'integer'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $recipients = User::query()->where('universe_id', $user->universe_id)->where('id', '!=', $user->id)
            ->when(isset($data['recipient_id']), fn ($query) => $query->whereKey($data['recipient_id']),
                fn ($query) => $query->where('name', $data['recipient']))->limit(2)->get(['id']);
        if ($recipients->count() !== 1) {
            throw ValidationException::withMessages(['recipient' => 'Joueur introuvable ou nom ambigu dans cet univers.']);
        }
        $recipient = $recipients->first();

        DB::table('player_messages')->insert([
            'universe_id' => $user->universe_id,
            'sender_id' => $user->id,
            'recipient_id' => $recipient->id,
            'body' => $data['body'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('messages.index', ['player' => $recipient->id]);
    }

    public function read(Request $request, int $player): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->universe_id === null, 403);
        User::query()->where('universe_id', $user->universe_id)->whereKey($player)->where('id', '!=', $user->id)->firstOrFail();
        DB::table('player_messages')->where('universe_id', $user->universe_id)
            ->where('sender_id', $player)->where('recipient_id', $user->id)->whereNull('read_at')
            ->update(['read_at' => now()]);

        return redirect()->route('messages.index', ['player' => $player]);
    }

    public function unread(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(['count' => $user->universe_id === null ? 0 : DB::table('player_messages')
            ->where('universe_id', $user->universe_id)->where('recipient_id', $user->id)->whereNull('read_at')->count()]);
    }
}
