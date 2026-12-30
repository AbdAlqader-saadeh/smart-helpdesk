<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\HasTwoFactor;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use BelongsToOrganization, HasApiTokens, HasFactory, HasTwoFactor, Notifiable;

    public const ROLE_CUSTOMER = 'customer';

    public const ROLE_AGENT = 'agent';

    public const ROLE_ADMIN = 'admin';

    public const ROLES = [
        self::ROLE_CUSTOMER,
        self::ROLE_AGENT,
        self::ROLE_ADMIN,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_last_step',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'deactivated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(static function (self $user): void {
            $user->organization_id ??= Organization::default()->id;
        });
    }

    /**
     * Get the tickets created by the user.
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function isStaff(): bool
    {
        return $this->isAgent() || $this->isAdmin();
    }

    public function scopeStaffOf($query, int $organizationId): void
    {
        $query->where('organization_id', $organizationId)
            ->whereIn('role', [self::ROLE_AGENT, self::ROLE_ADMIN])
            ->whereNull('deactivated_at');
    }

    /**
     * Validation rule: the ID must be an agent or admin of this organization.
     */
    public static function staffExistsRule(int $organizationId): Exists
    {
        return Rule::exists('users', 'id')
            ->where('organization_id', $organizationId)
            ->whereIn('role', [self::ROLE_AGENT, self::ROLE_ADMIN])
            ->whereNull('deactivated_at');
    }

    /** Block sign-in, revoke every token and take the person off staff work. */
    public function deactivate(): void
    {
        $this->forceFill(['deactivated_at' => now(), 'remember_token' => null])->save();
        $this->tokens()->delete();
        Ticket::where('assignee_id', $this->id)->update(['assignee_id' => null]);
        DB::table('team_user')->where('user_id', $this->id)->delete();
    }

    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    public function isAgent(): bool
    {
        return $this->role === self::ROLE_AGENT;
    }

    public function customRole(): BelongsTo
    {
        return $this->belongsTo(CustomRole::class);
    }

    /** Admins hold every permission; an agent only those of their custom role. */
    public function hasPermission(string $permission): bool
    {
        return $this->isAdmin() || in_array($permission, $this->permissions(), true);
    }

    /** @return list<string> */
    public function permissions(): array
    {
        if ($this->isAdmin()) {
            return CustomRole::PERMISSIONS;
        }

        $role = $this->isAgent() && $this->custom_role_id ? $this->customRole : null;

        return $role && $role->organization_id === $this->organization_id ? array_values($role->permissions) : [];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }
}
