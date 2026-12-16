<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterDocument extends Model
{
    public const CREATED_AT = 'uploaded_at';
    public const UPDATED_AT = null;

    protected $fillable = [
        'application_id',
        'uploaded_by_user_id',
        'document_kind',
        'original_filename',
        'storage_path',
        'mime_type',
        'file_size_bytes',
        'review_status',
        'review_note',
        'reviewed_by_user_id',
        'reviewed_at',
    ];

    protected $casts = ['uploaded_at' => 'datetime', 'reviewed_at' => 'datetime'];

    public function application(): BelongsTo
    {
        return $this->belongsTo(LetterApplication::class, 'application_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function canBeDeletedBy(User $user): bool
    {
        return $user->isCoordinator()
            || ($this->uploaded_by_user_id === $user->id && $this->review_status !== 'approved');
    }
}
