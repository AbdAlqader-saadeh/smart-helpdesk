<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\Organization;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * Register and issue a Sanctum token. Naming a new company makes the user its admin;
     * otherwise the user is a customer of the given (or default) organization.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(static function () use ($validated): User {
            $companyName = $validated['company_name'] ?? null;

            $organization = match (true) {
                $companyName !== null => Organization::createWithSlug($companyName),
                isset($validated['organization']) => Organization::where('slug', $validated['organization'])->firstOrFail(),
                default => Organization::default(),
            };

            $user = new User([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);
            $user->role = $companyName !== null ? User::ROLE_ADMIN : User::ROLE_CUSTOMER;
            $user->organization_id = $organization->id;
            $user->save();

            return $user;
        });

        $token = $user->createToken('auth_token', ['*'], $this->tokenExpiresAt())->plainTextToken;

        return response()->json([
            'user' => $user->load('organization:id,name,slug'),
            'token' => $token,
            'token_type' => 'Bearer',
        ], Response::HTTP_CREATED);
    }

    /**
     * Authenticate a user and issue a Sanctum token.
     *
     * @throws ValidationException
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::where('email', $validated['email'])->first();

        // A deactivated account gets the same answer as a wrong password.
        if (! $user || ! Hash::check($validated['password'], $user->password) || $user->deactivated_at) {
            throw ValidationException::withMessages([
                'email' => [__('messages.invalid_credentials')],
            ]);
        }

        // Asked only after the password is right, so it reveals nothing to a guesser.
        if ($user->hasTwoFactor()) {
            $code = $validated['code'] ?? '';

            if ($code === '' || ! $user->consumeTwoFactorCode($code)) {
                throw ValidationException::withMessages([
                    'code' => [__($code === '' ? 'messages.two_factor_required' : 'messages.two_factor_invalid')],
                ]);
            }
        }

        $tokenName = $validated['device_name'] ?? 'auth_token';
        $token = $user->createToken($tokenName, ['*'], $this->tokenExpiresAt())->plainTextToken;

        return response()->json([
            'user' => $user->load('organization:id,name,slug'),
            'token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    private function tokenExpiresAt(): ?DateTimeInterface
    {
        $minutes = (int) config('sanctum.expiration', 1440);

        return $minutes > 0 ? now()->addMinutes($minutes) : null;
    }

    /**
     * Revoke the authenticated user's current access token.
     */
    public function logout(Request $request): Response
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->noContent();
    }
}
