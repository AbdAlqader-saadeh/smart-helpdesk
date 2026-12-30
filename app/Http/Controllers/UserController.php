<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), Response::HTTP_FORBIDDEN);

        return response()->json(User::query()
            ->where('organization_id', $request->user()->organization_id)
            ->orderBy('name')
            ->select(['id', 'name', 'email', 'role', 'custom_role_id'])
            ->paginate(30));
    }

    /**
     * Change a member's role. Admins cannot change their own, so a company always keeps one.
     */
    public function update(Request $request, int $user): JsonResponse
    {
        $admin = $request->user();
        abort_unless($admin->isAdmin(), Response::HTTP_FORBIDDEN);

        $member = User::where('organization_id', $admin->organization_id)->findOrFail($user);
        abort_if($member->is($admin), Response::HTTP_FORBIDDEN);
        $role = $request->validate(['role' => ['required', Rule::in(User::ROLES)]])['role'];

        DB::transaction(function () use ($member, $role): void {
            $previous = $member->role;
            if ($previous === $role) {
                return;
            }

            $member->forceFill(['role' => $role])->save();

            // A customer can hold no staff work.
            if ($role === User::ROLE_CUSTOMER) {
                Ticket::where('assignee_id', $member->id)->update(['assignee_id' => null]);
                Team::where('organization_id', $member->organization_id)->get()
                    ->each(fn (Team $team) => $team->members()->detach($member->id));
            }

            AuditLog::record('user.role_changed', $member, ['role' => ['from' => $previous, 'to' => $role]]);
        });

        return response()->json(['data' => $member->only('id', 'name', 'email', 'role')]);
    }
}
