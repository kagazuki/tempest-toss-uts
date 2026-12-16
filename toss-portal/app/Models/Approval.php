<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Approval extends Model
{
    protected $fillable = ['application_id', 'approver_user_id', 'decision', 'note', 'decided_at'];

    protected $casts = ['decided_at' => 'datetime'];

    public function application(): BelongsTo
    {
        return $this->belongsTo(LetterApplication::class, 'application_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_user_id');
    }
}
