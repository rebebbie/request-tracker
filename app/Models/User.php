<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'user_type_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes, HasApiTokens;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function submitted_requests(): HasMany
    {
        return $this->hasMany(Request::class, 'requester_id');
    }

    public function assigned_requests(): HasMany
    {
        return $this->hasMany(Request::class, 'assigned_agent_id');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'agent' => $this->isAgent(),
            'requester' => $this->isRequester(),
            default => false,
        };
    }

    public function isAgent(): bool
    {
        return $this->user_type_id === 1;
    }
    public function isRequester(): bool
    {
        return $this->user_type_id === 2;
    }


    public function scopeAgents(Builder $query): void
    {
        $query->where('user_type_id', 1);
    }

    public function scopeRequesters(Builder $query): void
    {
        $query->where('user_type_id', 2);
    }
}
