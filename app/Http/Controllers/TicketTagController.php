<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Tag;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** Tags belong to one organization and are only ever shown to its staff. */
class TicketTagController extends Controller
{
    private const MAX_PER_TICKET = 10;

    public function all(Request $request): JsonResponse
    {
        abort_unless($request->user()->isStaff(), 403);

        return response()->json([
            'data' => Tag::query()->where('organization_id', $request->user()->organization_id)
                ->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function index(Ticket $ticket): JsonResponse
    {
        Gate::authorize('useStaffTools', $ticket);

        return $this->tagsOf($ticket);
    }

    public function store(Request $request, Ticket $ticket): JsonResponse
    {
        Gate::authorize('useStaffTools', $ticket);
        $name = Str::squish($request->validate(['name' => ['required', 'string', 'max:50']])['name']);
        abort_if($ticket->tags()->count() >= self::MAX_PER_TICKET, 422, __('messages.too_many_tags'));

        $tag = Tag::query()->where('organization_id', $ticket->organization_id)->where('name', $name)->first()
            ?? tap(new Tag(['name' => $name]), fn (Tag $tag) => $tag->forceFill(['organization_id' => $ticket->organization_id])->save());

        if ($ticket->tags()->syncWithoutDetaching([$tag->id])['attached'] !== []) {
            AuditLog::record('ticket.tag_added', $ticket, ['tag' => $tag->name]);
        }

        return $this->tagsOf($ticket);
    }

    public function destroy(Ticket $ticket, Tag $tag): Response
    {
        Gate::authorize('useStaffTools', $ticket);

        if ($ticket->tags()->detach($tag->id)) {
            AuditLog::record('ticket.tag_removed', $ticket, ['tag' => $tag->name]);
            // A tag nobody uses would only clutter the filter.
            if (DB::table('tag_ticket')->where('tag_id', $tag->id)->doesntExist()) {
                $tag->delete();
            }
        }

        return response()->noContent();
    }

    private function tagsOf(Ticket $ticket): JsonResponse
    {
        return response()->json(['data' => $ticket->tags()->get(['tags.id', 'name'])]);
    }
}
