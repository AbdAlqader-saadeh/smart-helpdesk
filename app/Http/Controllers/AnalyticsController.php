<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AnalyticsController extends Controller
{
    private const DAYS = 30;

    /** Numbers about the tickets opened in the last 30 days, for one company. */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('analytics.view'), Response::HTTP_FORBIDDEN);

        $from = now()->subDays(self::DAYS - 1)->startOfDay();
        // Computed in PHP so the same code runs on MySQL and SQLite.
        $tickets = Ticket::query()
            ->where('organization_id', $user->organization_id)
            ->where('created_at', '>=', $from)
            ->toBase()
            ->get(['status', 'priority', 'category', 'sentiment', 'csat_rating', 'created_at', 'first_responded_at', 'resolved_at', 'first_response_due_at', 'resolution_due_at']);

        $perDay = $tickets->countBy(fn (object $ticket): string => substr($ticket->created_at, 0, 10));
        $days = collect(range(0, self::DAYS - 1))->map(function (int $offset) use ($from, $perDay): array {
            $day = $from->copy()->addDays($offset)->toDateString();

            return ['date' => $day, 'count' => $perDay->get($day, 0)];
        });
        $group = fn (string $column): Collection => $tickets->countBy(fn (object $ticket): string => $ticket->{$column} ?? '—')->sortDesc();
        $hours = fn (string $column): ?float => ($done = $tickets->whereNotNull($column))->isEmpty() ? null
            : round($done->avg(fn (object $ticket): float => Carbon::parse($ticket->created_at)->diffInSeconds($ticket->{$column})) / 3600, 1);
        $late = fn (string $done, string $due): int => $tickets->filter(fn (object $ticket): bool => $ticket->{$due} !== null
            && Carbon::parse($ticket->{$done} ?? now())->gt($ticket->{$due}))->count();
        $rated = $tickets->whereNotNull('csat_rating');

        return response()->json(['data' => [
            'total' => $tickets->count(),
            'per_day' => $days,
            'status' => $group('status'),
            'priority' => $group('priority'),
            'category' => $group('category'),
            'sentiment' => $group('sentiment'),
            'first_response_hours' => $hours('first_responded_at'),
            'resolution_hours' => $hours('resolved_at'),
            'first_response_breaches' => $late('first_responded_at', 'first_response_due_at'),
            'resolution_breaches' => $late('resolved_at', 'resolution_due_at'),
            'csat_average' => $rated->isEmpty() ? null : round($rated->avg('csat_rating'), 1),
            'csat_count' => $rated->count(),
        ]]);
    }
}
