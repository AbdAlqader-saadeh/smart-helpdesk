<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * Time-based one-time passwords (authenticator apps) with single-use recovery codes.
 */
trait HasTwoFactor
{
    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null;
    }

    /** True for a fresh authenticator code or an unused recovery code; either works only once. */
    public function consumeTwoFactorCode(string $code): bool
    {
        $code = trim($code);

        return preg_match('/^\d{6}$/', $code) === 1
            ? $this->consumeTotp($code)
            : $this->consumeRecoveryCode($code);
    }

    public function consumeTotp(string $code): bool
    {
        $step = (new Google2FA)->verifyKeyNewer($this->two_factor_secret, $code, (int) $this->two_factor_last_step);

        if ($step === false) {
            return false;
        }

        // Conditional update: of two requests with the same code, only one wins.
        return static::query()->whereKey($this->getKey())
            ->where(fn ($q) => $q->whereNull('two_factor_last_step')->orWhere('two_factor_last_step', '<', $step))
            ->update(['two_factor_last_step' => $step]) === 1;
    }

    private function consumeRecoveryCode(string $code): bool
    {
        return DB::transaction(function () use ($code): bool {
            $user = static::query()->lockForUpdate()->findOrFail($this->getKey());
            $hashes = $user->two_factor_recovery_codes ?? [];
            $index = array_search(hash('sha256', Str::lower($code)), $hashes, true);

            if ($index === false) {
                return false;
            }

            array_splice($hashes, $index, 1);
            $user->forceFill(['two_factor_recovery_codes' => $hashes])->save();

            return true;
        });
    }

    /** @return list<string> the plain codes, shown once; only hashes are stored */
    public function issueRecoveryCodes(): array
    {
        $codes = array_map(fn (): string => Str::lower(Str::random(5).'-'.Str::random(5)), range(1, 8));

        $this->forceFill([
            'two_factor_recovery_codes' => array_map(fn (string $code): string => hash('sha256', $code), $codes),
        ])->save();

        return $codes;
    }
}
