<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CustomRole;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class CustomRoleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $organizationId = $this->adminOrganization($request);

        return response()->json([
            'data' => CustomRole::where('organization_id', $organizationId)->orderBy('name')->get(['id', 'name', 'permissions']),
            'permissions' => CustomRole::PERMISSIONS,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $organizationId = $this->adminOrganization($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('custom_roles')->where('organization_id', $organizationId)],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => [Rule::in(CustomRole::PERMISSIONS)],
        ]);

        $role = new CustomRole($data);
        $role->forceFill(['organization_id' => $organizationId])->save();
        AuditLog::record('role.created', $role);

        return response()->json(['data' => $role->only('id', 'name', 'permissions')], Response::HTTP_CREATED);
    }

    public function destroy(Request $request, int $role): Response
    {
        $role = CustomRole::where('organization_id', $this->adminOrganization($request))->findOrFail($role);
        AuditLog::record('role.deleted', $role);
        $role->delete();

        return response()->noContent();
    }

    /** Give an agent a custom role, or take it away with null. */
    public function assign(Request $request, int $user): JsonResponse
    {
        $organizationId = $this->adminOrganization($request);
        $member = User::where('organization_id', $organizationId)->findOrFail($user);
        $roleId = $request->validate([
            'custom_role_id' => ['present', 'nullable', 'integer', Rule::exists('custom_roles', 'id')->where('organization_id', $organizationId)],
        ])['custom_role_id'];
        abort_if($roleId !== null && ! $member->isAgent(), Response::HTTP_UNPROCESSABLE_ENTITY, __('messages.custom_role_agents_only'));

        $member->forceFill(['custom_role_id' => $roleId])->save();
        AuditLog::record('user.custom_role_changed', $member);

        return response()->json(['data' => $member->only('id', 'custom_role_id')]);
    }

    private function adminOrganization(Request $request): int
    {
        abort_unless($request->user()->isAdmin(), Response::HTTP_FORBIDDEN);

        return (int) $request->user()->organization_id;
    }
}
