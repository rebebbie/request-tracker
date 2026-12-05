<?php

namespace App\Models;

use App\Enums\RequestState;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Request extends Model
{
    protected $table = 'request';
    protected $primaryKey = 'request_id';
    protected $fillable = [
        'title',
        'description',
        'category_id',
        'priority_id',
        'requester_id',
        'last_updated_by_id',
    ];

    // requests start as New
    // after that, state and agent only change through app\Services\RequestWorkflow
    protected $attributes = [
        'state_id' => RequestState::New->value,
    ];
    protected $guarded = [
        'is_active',
    ];
    public function priority(): BelongsTo
    {
        return $this->belongsTo(Priority::class, 'priority_id', 'priority_id');
    }
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'category_id');
    }
    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class, 'state_id', 'state_id');
    }

    // withTrashed() needed for tracking soft-deleted users
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id')->withTrashed();
    }
    public function assigned_agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_agent_id')->withTrashed();
    }
    public function last_updated_by(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_updated_by_id')->withTrashed();
    }

    public function activities(): HasMany
    {
        return $this->hasMany(RequestActivity::class, 'request_id', 'request_id')
            ->orderByDesc('created_at');
    }

    // the timeline's first "activity" pulls from the created request
    public function initialActivity(): HasOne
    {
        return $this->hasOne(RequestActivity::class, 'request_id', 'request_id')
            ->where('type', 'created');
    }


    // Updates the request's activity timeline (displayed using ActivitiesRelationManager)
    public function addActivity(string $type, ?User $user, array $details = []): RequestActivity
    {
        return DB::transaction(function () use ($type, $user, $details): RequestActivity {
            $activity = $this->activities()->create([
                'type' => $type,
                'user_id' => $user?->id,
                ...$details,
            ]);

            //updates updated_at and last_updated_by_id even if nothing else changed
            $this->last_updated_by_id = $user?->id;
            $this->touch();

            return $activity;
        });
    }

    public function getRequestCode(): string
    {
        $code = '#';
        $formatted_id = str_pad($this->request_id, 5, '0', STR_PAD_LEFT);
        return $code . $formatted_id;
    }

    // requests the current user created or is assigned to
    public function scopeAttachedToCurrentUser(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where('requester_id', auth()->id())
            ->orWhere('assigned_agent_id', auth()->id()));
    }

    // requests the current user has permissions to see
    public function scopeAccessibleToCurrentUser(Builder $query): Builder
    {
        if (auth()->user()?->isAgent()) {
            return $query;
        }

        return $query->where('requester_id', auth()->id());
    }
}
