<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\SsoConnection;
use App\Models\User;
use App\Services\OpenIdConnect;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use RuntimeException;

class SsoController extends Controller
{
    private const SESSION = 'sso';

    /* ---- Admin settings (API) ---- */

    public function show(Request $request): JsonResponse
    {
        $connection = $this->adminConnection($request);

        return response()->json([
            'data' => $connection?->only('issuer', 'client_id'),
            'redirect_uri' => url('/sso/callback'),
            'login_url' => url('/sso?org='.$request->user()->organization->slug),
        ]);
    }

    public function update(Request $request, OpenIdConnect $oidc): JsonResponse
    {
        $connection = $this->adminConnection($request) ?? new SsoConnection;
        $data = $request->validate([
            'issuer' => ['required', 'url:https', 'max:255'],
            'client_id' => ['required', 'string', 'max:255'],
            'client_secret' => ['required', 'string', 'max:500'],
        ]);
        $connection->fill($data)->forceFill(['organization_id' => $request->user()->organization_id]);

        try {
            $oidc->discover($connection); // refuse a wrong issuer now, not at someone's sign-in
        } catch (RuntimeException) {
            return response()->json(['message' => __('messages.sso_bad_issuer'), 'errors' => ['issuer' => [__('messages.sso_bad_issuer')]]], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $connection->save();
        AuditLog::record('sso.saved', $connection);

        return $this->show($request);
    }

    public function destroy(Request $request): Response
    {
        if ($connection = $this->adminConnection($request)) {
            AuditLog::record('sso.removed', $connection);
            $connection->delete();
        }

        return response()->noContent();
    }

    /* ---- Sign-in (web, with a session) ---- */

    public function redirect(Request $request, string $slug, OpenIdConnect $oidc): RedirectResponse
    {
        $organization = Organization::where('slug', $slug)->first();
        $connection = $organization ? SsoConnection::where('organization_id', $organization->id)->first() : null;
        if (! $connection) {
            return redirect('/sso?failed=1');
        }

        $attempt = ['connection' => $connection->id, 'state' => Str::random(40), 'nonce' => Str::random(40), 'verifier' => Str::random(64)];
        $request->session()->put(self::SESSION, $attempt);

        try {
            return redirect()->away($oidc->authorizationUrl($connection, url('/sso/callback'), $attempt['state'], $attempt['nonce'], $attempt['verifier']));
        } catch (RuntimeException $exception) {
            report($exception);

            return redirect('/sso?failed=1');
        }
    }

    public function callback(Request $request, OpenIdConnect $oidc): Response|RedirectResponse
    {
        $attempt = $request->session()->pull(self::SESSION); // single use
        $connection = $attempt ? SsoConnection::find($attempt['connection']) : null;
        $code = $request->query('code');

        if (! $connection || ! is_string($code) || ! hash_equals($attempt['state'], (string) $request->query('state'))) {
            return redirect('/sso?failed=1');
        }

        try {
            $email = $oidc->verifiedEmail($connection, $code, url('/sso/callback'), $attempt['nonce'], $attempt['verifier']);
        } catch (RuntimeException $exception) {
            report($exception);

            return redirect('/sso?failed=1');
        }

        // Only people already in this company: a provider cannot create members or reach another company's.
        $user = User::where('organization_id', $connection->organization_id)->where('email', Str::lower($email))->first();

        // Whoever set up two-step verification keeps it: the company admin controls the provider.
        if (! $user || $user->deactivated_at || $user->hasTwoFactor()) {
            return redirect('/sso?failed='.($user?->hasTwoFactor() && ! $user->deactivated_at ? '2fa' : '1'));
        }

        $minutes = (int) config('sanctum.expiration', 1440);
        $token = $user->createToken('sso', ['*'], $minutes > 0 ? now()->addMinutes($minutes) : null)->plainTextToken;

        // Handed over in the page, never in the address bar or the server's logs.
        return response()
            ->view('sso', ['token' => $token, 'user' => $user->only('id', 'name', 'email', 'role'), 'failed' => null])
            ->header('Cache-Control', 'no-store');
    }

    private function adminConnection(Request $request): ?SsoConnection
    {
        abort_unless($request->user()->isAdmin(), Response::HTTP_FORBIDDEN);

        return SsoConnection::where('organization_id', $request->user()->organization_id)->first();
    }
}
