<?php

namespace App\Http\Controllers;

use App\Models\CannedResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Ready-made replies shared by the staff of one organization. */
class CannedResponseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->isStaff(), 403);

        return response()->json([
            'data' => CannedResponse::query()->where('organization_id', $request->user()->organization_id)
                ->orderBy('title')->get(['id', 'title', 'body']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->isStaff(), 403);

        $response = new CannedResponse($request->validate([
            'title' => ['required', 'string', 'max:100'],
            'body' => ['required', 'string', 'max:4000'],
        ]));
        $response->forceFill(['organization_id' => $request->user()->organization_id])->save();

        return response()->json(['data' => $response->only('id', 'title', 'body')], 201);
    }

    public function destroy(Request $request, CannedResponse $cannedResponse): Response
    {
        abort_unless($request->user()->isStaff(), 403);
        $cannedResponse->delete();

        return response()->noContent();
    }
}
