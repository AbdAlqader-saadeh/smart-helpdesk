<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BusinessSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/** Admin only. Without a saved schedule SLA time runs 24/7. */
class BusinessHoursController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        return response()->json([
            'data' => BusinessSchedule::where('organization_id', $request->user()->organization_id)
                ->first(['timezone', 'days', 'holidays']),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $time = 'regex:/^(([01]\d|2[0-3]):[0-5]\d|24:00)$/';
        $data = $request->validate([
            'timezone' => ['required', 'timezone:all_with_bc'],
            'days' => ['required', 'array', 'min:1', 'max:7'],
            'days.*.day' => ['required', 'integer', 'between:0,6', 'distinct'],
            'days.*.open' => ['required', 'string', $time],
            'days.*.close' => ['required', 'string', $time],
            'holidays' => ['present', 'array', 'max:200'],
            'holidays.*' => ['required', 'date_format:Y-m-d', 'distinct'],
        ]);

        // Zero-padded "HH:MM" strings compare correctly as text.
        foreach ($data['days'] as $index => $day) {
            if ($day['close'] <= $day['open']) {
                throw ValidationException::withMessages(["days.{$index}.close" => [__('messages.business_hours_order')]]);
            }
        }

        $schedule = BusinessSchedule::where('organization_id', $request->user()->organization_id)->first()
            ?? (new BusinessSchedule)->forceFill(['organization_id' => $request->user()->organization_id]);
        $schedule->fill([
            'timezone' => $data['timezone'],
            'days' => array_map(fn (array $day): array => ['day' => (int) $day['day'], 'open' => $day['open'], 'close' => $day['close']], array_values($data['days'])),
            'holidays' => array_values($data['holidays']),
        ])->save();
        AuditLog::record('business_hours.updated', $schedule);

        return response()->json(['data' => $schedule->only(['timezone', 'days', 'holidays'])]);
    }

    public function destroy(Request $request): Response
    {
        abort_unless($request->user()->isAdmin(), 403);

        $schedule = BusinessSchedule::where('organization_id', $request->user()->organization_id)->first();
        if ($schedule) {
            AuditLog::record('business_hours.deleted', $schedule);
            $schedule->delete();
        }

        return response()->noContent();
    }
}
