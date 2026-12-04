<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Request extends Model
{
    protected $table = 'request';
    protected $primaryKey = 'request_id';
    protected $fillable = [
        'title',
        'description',
        'category_id',
        'priority_id',
        'state_id',
        'requester_id',
        'assigned_agent_id',
        'last_updated_by_id',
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
    // withTrashed() allows for tracking soft-deleted users
    public function last_updated_by(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_updated_by_id')->withTrashed();
    }

    public function getRequestCode(): string
    {
        $code = '#';
        $formatted_id = str_pad($this->request_id, 5, '0', STR_PAD_LEFT);
        return $code . $formatted_id;
    }

    // requests the current user created or is assigned to
    // used for agent dashboard stats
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
