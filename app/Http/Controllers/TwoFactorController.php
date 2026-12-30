<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    /** Step 1: create a secret. It does nothing until a code from it is confirmed. */
    public function store(Request $request): JsonResponse
    {
        $request->validate(['password' => ['required', 'string', 'current_password:sanctum']]);
        $user = $request->user();
        abort_if($user->hasTwoFactor(), Response::HTTP_CONFLICT);

        $google = new Google2FA;
        $secret = $google->generateSecretKey(32);
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_last_step' => null])->save();

        $uri = $google->getQRCodeUrl(config('app.name'), $user->email, $secret);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(220, 2), new SvgImageBackEnd)))->writeString($uri);

        return response()->json([
            'secret' => $secret,
            'qr' => 'data:image/svg+xml;base64,'.base64_encode($svg),
        ]);
    }

    /** Step 2: prove the app works, then receive the recovery codes. */
    public function confirm(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $user = $request->user();
        abort_if($user->hasTwoFactor() || $user->two_factor_secret === null, Response::HTTP_CONFLICT);

        if (! $user->consumeTotp($data['code'])) {
            return response()->json(['message' => __('messages.two_factor_invalid')], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        AuditLog::record('user.two_factor_enabled', $user);

        return response()->json(['recovery_codes' => $user->issueRecoveryCodes()]);
    }

    public function destroy(Request $request): Response
    {
        $request->validate(['password' => ['required', 'string', 'current_password:sanctum']]);
        $user = $request->user();

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();
        AuditLog::record('user.two_factor_disabled', $user);

        return response()->noContent();
    }
}
