<?php

namespace App\Models;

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
        'requester_id',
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


    public function getRequestCode(): string
    {
        $code = $this->category->category_code;
        $formatted_id = str_pad($this->request_id, 8, '0', STR_PAD_LEFT);
        return $code . $formatted_id;
    }
}
