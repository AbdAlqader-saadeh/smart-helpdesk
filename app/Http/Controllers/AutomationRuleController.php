<?php

namespace App\Http\Controllers;

use App\Http\Requests\AutomationRuleRequest;
use App\Models\AutomationRule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Admin only. */
class AutomationRuleController extends Controller
{
    private const MAX_RULES = 50;

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        return response()->json([
            'data' => AutomationRule::where('organization_id', $request->user()->organization_id)->orderBy('id')->get(),
        ]);
    }

    public function store(AutomationRuleRequest $request): JsonResponse
    {
        $organizationId = $request->user()->organization_id;
        abort_if(AutomationRule::where('organization_id', $organizationId)->count() >= self::MAX_RULES, 422, __('messages.automation_too_many'));

        $rule = new AutomationRule($request->validated() + ['is_active' => true]);
        $rule->forceFill(['organization_id' => $organizationId, 'created_by' => $request->user()->id])->save();

        return response()->json(['data' => $rule], 201);
    }

    public function update(AutomationRuleRequest $request, AutomationRule $rule): JsonResponse
    {
        $rule->update($request->validated());

        return response()->json(['data' => $rule]);
    }

    public function destroy(Request $request, AutomationRule $rule): Response
    {
        abort_unless($request->user()->isAdmin(), 403);
        $rule->delete();

        return response()->noContent();
    }
}
