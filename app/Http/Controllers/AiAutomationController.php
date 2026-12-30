<?php

namespace App\Http\Controllers;

use App\Http\Resources\TicketResource;
use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\Ticket;
use App\Models\TicketQualityScore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AiAutomationController extends Controller
{
    private const SETTINGS = ['auto_reply_enabled', 'quality_scoring_enabled'];

    public function show(Request $request): JsonResponse
    {
        return $this->settings($this->organization($request));
    }

    public function update(Request $request): JsonResponse
    {
        $organization = $this->organization($request);
        $data = $request->validate(array_fill_keys(self::SETTINGS, ['sometimes', 'boolean']));

        $organization->forceFill($data)->save();
        AuditLog::record('ai_automation.saved', $request->user());

        return $this->settings($organization);
    }

    /** The customer says whether the automatic answer solved the problem. */
    public function feedback(Request $request, Ticket $ticket): TicketResource
    {
        $user = $request->user();
        abort_unless($user->isCustomer() && (int) $ticket->user_id === (int) $user->id, Response::HTTP_FORBIDDEN);
        $solved = $request->validate(['solved' => ['required', 'boolean']])['solved'];
        abort_if($ticket->auto_replied_at === null || $ticket->auto_reply_outcome !== null
            || in_array($ticket->status, ['resolved', 'closed'], true), Response::HTTP_CONFLICT);

        $ticket->forceFill($solved
            ? ['auto_reply_outcome' => 'solved', 'status' => 'resolved']
            : ['auto_reply_outcome' => 'human'])->save();

        return new TicketResource($ticket);
    }

    public function qualityScore(Request $request, Ticket $ticket): JsonResponse
    {
        abort_unless($request->user()->hasPermission('analytics.view'), Response::HTTP_FORBIDDEN);

        return response()->json(['data' => TicketQualityScore::query()
            ->where('ticket_id', $ticket->id)
            ->first(['clarity', 'tone', 'resolution', 'note', 'updated_at'])]);
    }

    private function organization(Request $request): Organization
    {
        abort_unless($request->user()->isAdmin(), Response::HTTP_FORBIDDEN);

        return $request->user()->organization;
    }

    private function settings(Organization $organization): JsonResponse
    {
        return response()->json(['data' => collect(self::SETTINGS)
            ->mapWithKeys(fn (string $key): array => [$key => (bool) $organization->{$key}])]);
    }
}
