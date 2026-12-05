<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One entry in a request's history (created, comment, field_change, state_change, assigned).
 * Append-only: rows are never edited or deleted.
 */
class RequestActivity extends Model
{
    const UPDATED_AT = null;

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
}
