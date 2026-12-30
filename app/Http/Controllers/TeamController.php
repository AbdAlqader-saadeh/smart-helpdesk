<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Staff read the teams and colleagues of their organization; only admins change them.
 */
class TeamController extends Controller
{
    public function staff(Request $request): JsonResponse
    {
        abort_unless($request->user()->isStaff(), 403);

        return response()->json([
            'data' => User::query()
                ->staffOf($request->user()->organization_id)
                ->orderBy('name')
                ->get(['id', 'name', 'role']),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->isStaff(), 403);

        return response()->json([
            'data' => Team::query()
                ->where('organization_id', $request->user()->organization_id)
                ->with('members:id,name,role')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $organizationId = $request->user()->organization_id;

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100',
                Rule::unique('teams')->where('organization_id', $organizationId)],
        ]);

        $team = new Team($data);
        $team->forceFill(['organization_id' => $organizationId])->save();

        return response()->json(['data' => $team->load('members:id,name,role')], 201);
    }

    public function destroy(Request $request, Team $team): Response
    {
        abort_unless($request->user()->isAdmin(), 403);
        $team->delete();

        return response()->noContent();
    }

    public function addMember(Request $request, Team $team): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'user_id' => ['required', 'integer', User::staffExistsRule($team->organization_id)],
        ]);

        $team->members()->syncWithoutDetaching([$data['user_id']]);
        AuditLog::record('team.member_added', $team, ['user_id' => (int) $data['user_id']]);

        return response()->json(['data' => $team->load('members:id,name,role')]);
    }

    public function removeMember(Request $request, Team $team, int $user): Response
    {
        abort_unless($request->user()->isAdmin(), 403);
        if ($team->members()->detach($user)) {
            AuditLog::record('team.member_removed', $team, ['user_id' => $user]);
        }

        return response()->noContent();
    }
}
