<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class AiUsageController extends Controller
{
    /** The company's AI calls over the last 30 days, per feature. */
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), Response::HTTP_FORBIDDEN);

        $inputPrice = config('services.gemini.price_input_per_million');
        $outputPrice = config('services.gemini.price_output_per_million');
        $priced = is_numeric($inputPrice) && is_numeric($outputPrice);

        $rows = DB::table('ai_usage')
            ->where('organization_id', $request->user()->organization_id)
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('feature')
            ->orderBy('feature')
            ->selectRaw('feature, count(*) as calls, coalesce(sum(input_tokens), 0) as input_tokens, coalesce(sum(output_tokens), 0) as output_tokens')
            ->get()
            ->map(fn (object $row): array => [
                'feature' => $row->feature,
                'calls' => (int) $row->calls,
                'input_tokens' => (int) $row->input_tokens,
                'output_tokens' => (int) $row->output_tokens,
                // No price configured means no figure, not a wrong one.
                'cost_usd' => $priced ? round(($row->input_tokens * $inputPrice + $row->output_tokens * $outputPrice) / 1_000_000, 4) : null,
            ]);

        return response()->json(['data' => $rows]);
    }
}
