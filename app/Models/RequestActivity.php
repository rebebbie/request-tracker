<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One entry in a request's history (created, comment, field_change, state_change, assigned).
 * Append-only: rows are never edited or deleted.
 */
class RequestActivity extends Model
{
    const UPDATED_AT = null;

    // display labels for the fields tracked in field/state/assignment changes
    public const FIELD_LABELS = [
        'title' => 'Title',
        'description' => 'Description',
        'category_id' => 'Category',
        'priority_id' => 'Priority',
        'state_id' => 'State',
        'assigned_agent_id' => 'Assigned Agent',
    ];

    protected $table = 'request_activity';
    protected $primaryKey = 'request_activity_id';
    protected $fillable = [
        'request_id',
        'user_id',
        'type',
        'body',
        'field',
        'old_value',
        'new_value',
        'is_internal_comment',
    ];

    protected function casts(): array
    {
        return [
            'is_internal_comment' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(Request::class, 'request_id', 'request_id');
    }

    // if no user is linked, app will assume it was a "System" action
    // i.e. auto-closing a ticket after 7 days of it being marked as Resolved
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    // internal comments are for agents only
    public function scopeVisibleToCurrentUser(Builder $query): Builder
    {
        if (auth()->user()?->isAgent()) {
            return $query;
        }

        return $query->where('is_internal_comment', false);
    }

    // turns a stored old/new value into readable text, e.g. a state id into its name
    public static function displayValue(string $field, ?string $value): string
    {
        if (blank($value)) {
            return 'None';
        }

        $name = match ($field) {
            'category_id' => Category::find($value)?->category_name,
            'priority_id' => Priority::find($value)?->priority_name,
            'state_id' => State::find($value)?->state_name,
            'assigned_agent_id' => User::withTrashed()->find($value)?->name,
            default => $value,
        };

        return $name ?? '(removed)';
    }
}
