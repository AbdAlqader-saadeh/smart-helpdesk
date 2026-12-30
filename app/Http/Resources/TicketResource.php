<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'priority' => $this->priority,
            'category' => $this->category,
            'sentiment' => $this->when(
                $request->user()?->isAgent() || $request->user()?->isAdmin(),
                $this->sentiment,
            ),
            'suggested_reply' => $this->when(
                $request->user()?->isAgent() || $request->user()?->isAdmin(),
                $this->suggested_reply,
            ),
            'assignee_id' => $this->when((bool) $request->user()?->isStaff(), $this->assignee_id),
            'assignee' => $this->when((bool) $request->user()?->isStaff(), fn () => $this->assignee?->only('id', 'name')),
            'team_id' => $this->when((bool) $request->user()?->isStaff(), $this->team_id),
            'user' => $this->whenLoaded('user', fn (): array => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
