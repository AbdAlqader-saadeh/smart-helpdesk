<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[ObservedBy(AuditObserver::class)]
class Team extends Model
{
    use BelongsToOrganization;

    protected $fillable = ['name'];

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
