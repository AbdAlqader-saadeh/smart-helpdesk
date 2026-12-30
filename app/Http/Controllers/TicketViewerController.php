<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

/**
 * Collision warning: each open ticket page reports in every few seconds and learns who else did.
 * A lost update under concurrency is repaired by the next heartbeat, so no lock is taken.
 */
class TicketViewerController extends Controller
{
    /** Longer than the browser's 15 second interval, so one late beat is not a departure. */
    private const SECONDS = 40;

    public function __invoke(Request $request, Ticket $ticket): JsonResponse
    {
        Gate::authorize('useStaffTools', $ticket);

        $user = $request->user();
        $key = "ticket_viewers:{$ticket->id}";
        $cutoff = now()->subSeconds(self::SECONDS)->getTimestamp();

        $viewers = array_filter((array) Cache::get($key, []), static fn (array $viewer): bool => $viewer['seen'] > $cutoff);
        $viewers[$user->id] = ['name' => $user->name, 'seen' => now()->getTimestamp()];
        Cache::put($key, $viewers, self::SECONDS);

        unset($viewers[$user->id]);

        return response()->json(['data' => array_values(array_column($viewers, 'name'))]);
    }
}
