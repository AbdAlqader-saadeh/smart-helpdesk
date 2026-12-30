<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\InvitationNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

class InvitationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->requireAdmin($request);

        return response()->json(['data' => Invitation::query()
            ->where('organization_id', $request->user()->organization_id)
            ->pending()
            ->latest()
            ->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->requireAdmin($request);
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(User::ROLES)],
        ]);

        $admin = $request->user();
        $token = Str::random(48);
        // Inviting the same address again replaces the old link.
        $invitation = Invitation::firstOrNew(['organization_id' => $admin->organization_id, 'email' => $data['email']]);
        $invitation->forceFill([
            'role' => $data['role'],
            'invited_by' => $admin->id,
            'token_hash' => Invitation::hashToken($token),
            'expires_at' => now()->addDays(Invitation::DAYS_VALID),
            'accepted_at' => null,
        ])->save();

        $url = route('invite', $token);
        try {
            Notification::route('mail', $data['email'])
                ->notify(new InvitationNotification($url, $admin->organization->name));
        } catch (Throwable $exception) {
            report($exception); // The admin still gets the link to share by hand.
        }

        AuditLog::record('invitation.created', $invitation, ['role' => $data['role']]);

        return response()->json(['data' => $invitation, 'url' => $url], Response::HTTP_CREATED);
    }

    public function destroy(Request $request, int $invitation): Response
    {
        $this->requireAdmin($request);
        Invitation::where('organization_id', $request->user()->organization_id)->findOrFail($invitation)->delete();

        return response()->noContent();
    }

    /** Public: the secret token is the proof that the person received the invitation. */
    public function accept(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($data): User {
            $invitation = Invitation::query()->pending()
                ->where('token_hash', Invitation::hashToken($data['token']))
                ->lockForUpdate()
                ->first();

            if (! $invitation || User::where('email', $invitation->email)->exists()) {
                throw ValidationException::withMessages(['token' => [__('messages.invite_invalid')]]);
            }

            $user = new User(['name' => $data['name'], 'email' => $invitation->email, 'password' => $data['password']]);
            $user->role = $invitation->role;
            $user->organization_id = $invitation->organization_id;
            $user->email_verified_at = now();
            $user->save();
            $invitation->forceFill(['accepted_at' => now()])->save();

            return $user;
        });

        return response()->json(['email' => $user->email], Response::HTTP_CREATED);
    }

    private function requireAdmin(Request $request): void
    {
        abort_unless($request->user()->isAdmin(), Response::HTTP_FORBIDDEN);
    }
}
