<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Records every Gemini call with the company and feature that caused it.
 * Token counts only: prices change, so cost is worked out when it is shown.
 */
class AiMeter
{
    /** @var array{feature: string, organization: int|null}|null */
    private static ?array $current = null;

    public static function for(string $feature, ?int $organizationId, Closure $callback): mixed
    {
        $previous = self::$current;
        self::$current = ['feature' => $feature, 'organization' => $organizationId];

        try {
            return $callback();
        } finally {
            self::$current = $previous;
        }
    }

    /** Called for each HTTP response from the Gemini API. */
    public static function recordCurrent(string $model, mixed $usage): void
    {
        self::record(self::$current['feature'] ?? 'other', self::$current['organization'] ?? null, $model, $usage);
    }

    public static function record(string $feature, ?int $organizationId, string $model, mixed $usage): void
    {
        $count = fn (string ...$keys): ?int => is_array($usage) && array_intersect_key($usage, array_flip($keys)) !== []
            ? array_sum(array_map(fn (string $key): int => (int) ($usage[$key] ?? 0), $keys))
            : null;

        try {
            DB::table('ai_usage')->insert([
                'organization_id' => $organizationId,
                'feature' => $feature,
                'model' => mb_substr($model, 0, 80),
                'input_tokens' => $count('total_input_tokens', 'total_tool_use_tokens'),
                // Thinking tokens are billed as output.
                'output_tokens' => $count('total_output_tokens', 'total_thought_tokens'),
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            report($exception); // Accounting must never break the feature itself.
        }
    }
}
