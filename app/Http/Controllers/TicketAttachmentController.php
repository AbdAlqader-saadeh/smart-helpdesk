<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketAttachment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Files live on the private disk and are only streamed after an access check.
 */
class TicketAttachmentController extends Controller
{
    public const MAX_KILOBYTES = 2048;

    private const MAX_PER_TICKET = 20;

    public function index(Request $request, Ticket $ticket): JsonResponse
    {
        Gate::authorize('view', $ticket);

        return response()->json([
            'data' => $ticket->attachments()
                ->when(! $request->user()->isStaff(), fn ($query) => $query->where('is_internal', false))
                ->with('user:id,name')
                ->oldest('id')
                ->get(),
        ]);
    }

    public function store(Request $request, Ticket $ticket): JsonResponse
    {
        Gate::authorize('view', $ticket);

        $data = $request->validate([
            'file' => ['required', 'file', 'max:'.self::MAX_KILOBYTES,
                'mimes:jpg,jpeg,png,webp,pdf,txt,csv', 'extensions:jpg,jpeg,png,webp,pdf,txt,log,csv'],
            'is_internal' => $request->user()->isStaff() ? ['sometimes', 'boolean'] : ['missing'],
        ]);

        abort_if($ticket->attachments()->count() >= self::MAX_PER_TICKET, 422, __('messages.too_many_attachments'));

        $file = $request->file('file');
        $attachment = new TicketAttachment;
        $attachment->forceFill([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'original_name' => Str::limit(basename(str_replace(['\\', '%'], ['/', '_'], $file->getClientOriginalName())), 150, ''),
            'path' => $file->store("attachments/{$ticket->id}", 'local'),
            'size' => $file->getSize(),
            'is_internal' => (bool) ($data['is_internal'] ?? false),
        ])->save();

        return response()->json(['data' => $attachment->load('user:id,name')], 201);
    }

    public function show(Request $request, Ticket $ticket, TicketAttachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $ticket);
        abort_if($attachment->is_internal && ! $request->user()->isStaff(), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name, [
            'Content-Type' => 'application/octet-stream',
        ]);
    }

    public function destroy(Request $request, Ticket $ticket, TicketAttachment $attachment): Response
    {
        abort_unless($request->user()->isAdmin(), 403);

        Storage::disk('local')->delete($attachment->path);
        $attachment->delete();

        return response()->noContent();
    }
}
